<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\FoodCategory;
use App\Models\FoodOrder;
use App\Models\Stall;
use App\Models\TicketCategory;
use App\Models\TicketOrder;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Support\DemoCheckout;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class CurugBayanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoSeeder::class);
    }

    /**
     * Mengambil akun berdasarkan role.
     */
    private function account(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

    /**
     * Membuat pemesanan tiket.
     */
    private function book(User $visitor, string $method): TicketOrder
    {
        $category = TicketCategory::firstOrFail();

        $payload = [
            'visit_date' => today()->toDateString(),
            'category' => $category->id,
            'quantity' => 2,
            'method' => $method,
            'total' => 1,
            'checkout_key' => (string) Str::uuid(),
        ];

        $this->actingAs($visitor)
            ->post(route('pengunjung.book.store'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = TicketOrder::latest('id')->firstOrFail();

        $this->assertSame(
            $category->price * 2,
            (int) $order->total
        );

        $this->assertSame('unpaid', $order->status);

        // Memastikan checkout tidak membuat pesanan ganda.
        $this->post(route('pengunjung.book.store'), $payload)
            ->assertRedirect(route('pengunjung.tickets.show', $order));

        $this->assertSame(
            1,
            TicketOrder::where('checkout_key', $payload['checkout_key'])->count()
        );

        return $order;
    }

    /**
     * Halaman publik, registrasi, role, dan dashboard.
     */
    public function test_public_pages_registration_roles_and_dashboard_menus(): void
    {
        foreach (['landing', 'conditions', 'menu', 'login', 'register'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('landing'))
            ->assertSee('Belum dikonfirmasi')
            ->assertSee('Jelajahi Keindahan');

        $this->get(route('pengunjung.tickets'))
            ->assertRedirect(route('login'));

        // Registrasi tidak boleh menentukan role sendiri.
        $this->post(route('register.submit'), [
            'name' => 'Pengunjung Uji',
            'email' => 'uji@example.test',
            'password' => 'Pengunjung-Aman42',
            'password_confirmation' => 'Pengunjung-Aman42',
            'role' => 'manajer',
        ])->assertRedirect(route('dashboard'));

        $account = User::where('email', 'uji@example.test')->firstOrFail();

        $this->assertSame('pengunjung', $account->role);

        $this->assertTrue(
            Hash::check('Pengunjung-Aman42', $account->password)
        );

        $this->get(route('manajer.home'))->assertForbidden();
        $this->get(route('loket.home'))->assertForbidden();

        $this->post(route('logout'))
            ->assertRedirect(route('landing'));

        $this->assertGuest();

        $menus = [
            'pengunjung' => [
                'pengunjung.home',
                'pengunjung.book',
                'pengunjung.tickets',
                'pengunjung.food',
                'pengunjung.comments',
                'pengunjung.conditions',
                'conditions',
                'profile',
            ],

            'loket' => [
                'loket.home',
                'loket.recap',
                'loket.bookings',
                'loket.verify',
                'loket.visitors',
                'profile',
            ],

            'manajer' => [
                'manajer.home',
                'manajer.sales',
                'manajer.reports',
                'manajer.visitors',
                'manajer.catalog.tickets',
                'manajer.catalog.food',
                'manajer.catalog.stall',
                'manajer.conditions',
                'manajer.comments',
                'manajer.refunds',
                'manajer.settings',
                'profile',
            ],
        ];

        foreach ($menus as $role => $routes) {
            $this->post(route('login.submit'), [
                'email' => "$role@curugbayan.test",
                'password' => 'Bayan-Demo!2026',
            ])->assertRedirect(route('dashboard'));

            $this->get(route('dashboard'))
                ->assertRedirect(route("$role.home"));

            foreach ($routes as $route) {
                $this->get(route($route))->assertOk();
            }

            $this->post(route('logout'))
                ->assertRedirect(route('landing'));
        }

        // Pengujian perubahan profil.
        $this->actingAs($this->account('pengunjung'))
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'pengunjung@curugbayan.test',
                'current_password' => 'Bayan-Demo!2026',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'Nama Baru',
        ]);
    }

    /**
     * Pengujian pembayaran QRIS dan penerbitan tiket.
     */
    public function test_demo_qris_issues_a_demo_ticket_without_crediting_revenue(): void
    {
        config(['demo.checkout' => true]);

        $visitor = $this->account('pengunjung');

        $this->actingAs($visitor)
            ->get(route('pengunjung.book'))
            ->assertOk()
            ->assertSee('QRIS');

        // Pesanan tunai tidak dapat diselesaikan melalui QRIS.
        $cashOrder = $this->book($visitor, 'cash');

        $this->actingAs($visitor)
            ->post(route('pengunjung.tickets.qris-demo', $cashOrder))
            ->assertNotFound();

        // Membuat pesanan QRIS.
        $order = $this->book($visitor, DemoCheckout::QRIS);

        $complete = route('pengunjung.tickets.qris-demo', $order);
        $detail = route('pengunjung.tickets.show', $order);
        $pdf = route('pengunjung.tickets.pdf', $order);

        // Tiket belum diterbitkan sebelum pembayaran.
        $this->actingAs($visitor)
            ->get($detail)
            ->assertOk()
            ->assertSee('Selesaikan pembayaran')
            ->assertSee('Belum diterbitkan')
            ->assertDontSee('Unduh tiket PDF');

        $this->actingAs($visitor)
            ->get($pdf)
            ->assertForbidden();

        // Akun lain tidak boleh menyelesaikan pembayaran.
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->post($complete)
            ->assertNotFound();

        // Kembalikan autentikasi kepada pemilik tiket.
        $this->actingAs($visitor)
            ->post($complete, [
                'qris_consent' => '1',
            ])
            ->assertRedirect($detail);

        $this->assertSame(
            'success',
            $order->refresh()->status
        );

        // Pembayaran ulang harus ditolak.
        $this->actingAs($visitor)
            ->post($complete, [
                'qris_consent' => '1',
            ])
            ->assertConflict();

        // Tiket sudah diterbitkan.
        $this->actingAs($visitor)
            ->get($detail)
            ->assertOk()
            ->assertSee('Unduh tiket PDF')
            ->assertDontSee('Ajukan pengembalian dana');

        $this->actingAs($visitor)
            ->get($pdf)
            ->assertDownload($order->code . '.pdf');

        // Pengembalian dana tidak tersedia untuk transaksi ini.
        $this->actingAs($visitor)
            ->post(route('pengunjung.tickets.refund', $order), [
                'method' => 'cash',
                'reason' => 'Pengajuan pengembalian dana.',
                'refund_consent' => '1',
            ])
            ->assertConflict();

        // Transaksi QRIS tidak menambah pendapatan.
        $this->actingAs($this->account('loket'))
            ->get(route('loket.recap'))
            ->assertOk()
            ->assertSee('QRIS Demo');

        $this->actingAs($this->account('manajer'))
            ->get(route('manajer.sales'))
            ->assertOk()
            ->assertDontSee($order->code);

        $this->get(route('manajer.home'))
            ->assertOk()
            ->assertViewHas('revenue', 0);

        // Menonaktifkan fitur checkout.
        config(['demo.checkout' => false]);

        $this->actingAs($visitor)
            ->get(route('pengunjung.book'))
            ->assertDontSee('QRIS Demo');

        $this->actingAs($visitor)
            ->post($complete)
            ->assertNotFound();

        $this->actingAs($visitor)
            ->get($pdf)
            ->assertForbidden();
    }

    /**
     * Pengujian checkout makanan dan WhatsApp.
     */
    public function test_food_checkout_previews_the_demo_whatsapp_message(): void
    {
        config(['demo.checkout' => true]);

        $stall = Stall::firstOrFail();
        $product = $stall->products()->firstOrFail();

        $visitor = $this->account('pengunjung');

        $this->actingAs($visitor)
            ->post(route('pengunjung.food.cart', $stall), [
                'quantities' => [
                    $product->id => 2,
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('pengunjung.food.stall', $stall))
            ->assertSee(DemoCheckout::WHATSAPP_NUMBER);

        $checkout = $this->actingAs($visitor)
            ->post(route('pengunjung.food.checkout', $stall), [
                'whatsapp_consent' => '1',
            ]);

        $order = FoodOrder::firstOrFail();

        $this->assertSame(
            DemoCheckout::WHATSAPP_NUMBER,
            $order->whatsapp_number
        );

        $checkout->assertRedirect(
            route('pengunjung.food.show', $order)
        );

        $this->get(route('pengunjung.food.show', $order))
            ->assertOk()
            ->assertSee('WhatsApp')
            ->assertSee('Pratinjau pesan')
            ->assertSee($product->name)
            ->assertDontSee('https://wa.me/');
    }

    /**
     * Pengujian transfer, PDF, dan pengembalian dana.
     */
    public function test_ticket_transfer_pdf_and_refund_use_the_verified_payment(): void
    {
        Storage::fake('local');

        $visitor = $this->account('pengunjung');
        $staff = $this->account('loket');
        $manager = $this->account('manajer');

        WebsiteSetting::whereKey(1)->update([
            'bank_details' => 'Instruksi uji',
        ]);

        $order = $this->book($visitor, 'transfer');

        $show = route('pengunjung.tickets.show', $order);
        $pdf = route('pengunjung.tickets.pdf', $order);

        $this->actingAs($visitor)
            ->get($show)
            ->assertOk()
            ->assertSee('Instruksi uji')
            ->assertDontSee('data:image/png');

        $this->actingAs($visitor)
            ->get($pdf)
            ->assertForbidden();

        // Pengguna lain tidak dapat melihat tiket.
        $this->actingAs(User::factory()->create())
            ->get($show)
            ->assertNotFound();

        // Petugas tidak dapat memverifikasi sebelum bukti dikirim.
        $this->actingAs($staff)
            ->post(route('loket.transactions.verify', $order), [
                'decision' => 'accept',
                'action_consent' => '1',
            ])
            ->assertConflict();

        $upload = route('pengunjung.tickets.proof', $order);
        $verify = route('loket.transactions.verify', $order);

        // File bukti harus berupa gambar.
        $this->actingAs($visitor)
            ->post($upload, [
                'reference' => 'TF-01',
                'proof' => UploadedFile::fake()->create('bukti.php', 1),
            ])
            ->assertSessionHasErrors('proof');

        $this->actingAs($visitor)
            ->post($upload, [
                'reference' => 'TF-01',
                'proof' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'review',
            $order->refresh()->status
        );

        // Petugas memeriksa bukti pembayaran.
        $this->actingAs($staff)
            ->get(route('loket.verify'))
            ->assertOk()
            ->assertSee($order->code);

        $this->get(route('loket.transactions.proof', $order))
            ->assertDownload('Pembayaran-' . $order->code . '.png');

        // Menolak bukti pembayaran pertama.
        $this->actingAs($staff)
            ->post($verify, [
                'decision' => 'reject',
                'note' => 'Bukti tidak cocok.',
                'action_consent' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'unpaid',
            $order->refresh()->status
        );

        $this->actingAs($visitor)
            ->get($show)
            ->assertSee('Bukti tidak cocok.');

        // Mengirim ulang bukti pembayaran.
        $this->actingAs($visitor)
            ->post($upload, [
                'reference' => 'TF-02',
                'proof' => UploadedFile::fake()->image('ulang.png'),
            ])
            ->assertSessionHasNoErrors();

        // Petugas menerima pembayaran.
        $this->actingAs($staff)
            ->post($verify, [
                'decision' => 'accept',
                'action_consent' => '1',
            ])
            ->assertSessionHasNoErrors();

        // Verifikasi ulang tidak diperbolehkan.
        $this->actingAs($staff)
            ->post($verify, [
                'decision' => 'accept',
                'action_consent' => '1',
            ])
            ->assertConflict();

        // QR tiket diterbitkan setelah pembayaran diverifikasi.
        $this->actingAs($visitor)
            ->get($show)
            ->assertOk()
            ->assertSee('data:image/png');

        $ticketPdf = $this->actingAs($visitor)
            ->get($pdf)
            ->assertDownload($order->code . '.pdf');

        $this->assertStringStartsWith(
            '%PDF-',
            $ticketPdf->getContent()
        );

        // Pengajuan refund transfer membutuhkan rekening tujuan.
        $this->actingAs($visitor)
            ->post(route('pengunjung.tickets.refund', $order), [
                'method' => 'transfer',
                'reason' => 'Ada perubahan jadwal kunjungan.',
                'refund_consent' => '1',
            ])
            ->assertSessionHasErrors('destination');

        $this->actingAs($visitor)
            ->post(route('pengunjung.tickets.refund', $order), [
                'method' => 'transfer',
                'reason' => 'Ada perubahan jadwal kunjungan.',
                'destination' => 'Rekening uji',
                'refund_consent' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->get($pdf)->assertForbidden();

        $refund = $order->refund()->firstOrFail();

        // Tiket yang sedang dalam proses refund tidak dapat digunakan.
        $this->actingAs($staff)
            ->post(route('loket.transactions.redeem', $order), [
                'redeem_consent' => '1',
            ])
            ->assertConflict();

        // Pengunjung tidak boleh mengubah status refund.
        $this->actingAs($visitor)
            ->patch(route('manajer.refunds.update', $refund), [
                'status' => 'approved',
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('manajer.refunds'))
            ->assertOk()
            ->assertSee($order->code);

        $this->patch(route('manajer.refunds.update', $refund), [
            'status' => 'processing',
        ])->assertConflict();

        foreach (['approved', 'processing'] as $status) {
            $this->actingAs($manager)
                ->patch(route('manajer.refunds.update', $refund), [
                    'status' => $status,
                ])
                ->assertSessionHasNoErrors();
        }

        // Menyelesaikan pengembalian dana.
        $this->actingAs($manager)
            ->patch(route('manajer.refunds.update', $refund), [
                'status' => 'completed',
                'reference' => 'REF-01',
                'proof' => UploadedFile::fake()->image('pengembalian.png'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            'cancelled',
            $order->refresh()->status
        );

        $this->actingAs($visitor)
            ->get(route('refund.proof', $refund))
            ->assertDownload('Bukti-' . $order->code . '.png');

        $this->actingAs(User::factory()->create())
            ->get(route('refund.proof', $refund))
            ->assertNotFound();
    }

    /**
     * Pengujian pembayaran tunai, QR, dan laporan.
     */
    public function test_cash_qr_redemption_and_filtered_reports(): void
    {
        $visitor = $this->account('pengunjung');
        $staff = $this->account('loket');
        $manager = $this->account('manajer');

        $order = $this->book($visitor, 'cash');

        // Petugas memverifikasi pembayaran tunai.
        $this->actingAs($staff)
            ->post(route('loket.transactions.verify', $order), [
                'decision' => 'accept',
                'action_consent' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->get(URL::signedRoute('loket.scan', [
            'code' => $order->code,
        ]))->assertRedirect(
            route('loket.transactions.show', $order)
        );

        $this->get(route('loket.scan', [
            'code' => $order->code,
        ]))->assertForbidden();

        $this->actingAs($staff)
            ->get(route('loket.transactions.show', $order))
            ->assertOk()
            ->assertSee('Tandai tiket digunakan');

        // Tiket hanya dapat digunakan satu kali.
        $this->post(route('loket.transactions.redeem', $order), [
            'redeem_consent' => '1',
        ])->assertSessionHasNoErrors();

        $this->post(route('loket.transactions.redeem', $order), [
            'redeem_consent' => '1',
        ])->assertConflict();

        $this->get(route('loket.recap.pdf'))
            ->assertDownload('laporan-curug-bayan.pdf');

        // Filter laporan penjualan.
        $this->actingAs($manager)
            ->get(route('manajer.sales', [
                'q' => $order->code,
                'month' => today()->month,
            ]))
            ->assertOk()
            ->assertSee($order->code);

        $this->get(route('manajer.sales', [
            'q' => 'tidak-ada',
        ]))
            ->assertOk()
            ->assertDontSee($order->code);

        $report = $this->get(route('manajer.sales.excel', [
            'q' => $order->code,
        ]))->assertDownload('laporan-curug-bayan.xlsx');

        $this->assertStringStartsWith(
            'PK',
            $report->streamedContent()
        );
    }

    /**
     * Pengujian katalog, kondisi wisata, WhatsApp, dan komentar.
     */
    public function test_catalog_conditions_whatsapp_and_comment_reply(): void
    {
        Storage::fake('public');

        $visitor = $this->account('pengunjung');
        $manager = $this->account('manajer');

        // Pengaturan website.
        $this->actingAs($manager)
            ->patch(route('manajer.settings.update'), [
                'operating_status' => 'open',
                'hours' => '08.00–16.00',
                'whatsapp_number' => '6200000000000',
            ])
            ->assertSessionHasNoErrors();

        // Pembaruan kondisi wisata.
        $this->actingAs($manager)
            ->post(route('manajer.conditions.update'), [
                'water_level' => 'caution',
                'flow' => '1.25',
                'weather' => 'Mendung',
                'density_level' => 'safe',
                'visitors' => 2,
                'capacity' => 20,
            ])
            ->assertSessionHasNoErrors();

        $this->get(route('conditions'))
            ->assertOk()
            ->assertSee('1,25')
            ->assertSee('Mendung')
            ->assertSee('Waspada');

        // Menambahkan kategori tiket.
        $this->actingAs($manager)
            ->post(route('manajer.catalog.tickets.save'), [
                'name' => 'Keluarga',
                'price' => 45000,
                'active' => 1,
            ])
            ->assertSessionHasNoErrors();

        $category = TicketCategory::where('name', 'Keluarga')
            ->firstOrFail();

        // Memperbarui kategori tiket.
        $this->post(route('manajer.catalog.tickets.save', $category), [
            'name' => 'Keluarga',
            'price' => 50000,
            'active' => 1,
        ])->assertSessionHasNoErrors();

        // Menambahkan warung.
        $this->post(route('manajer.catalog.stall.save'), [
            'name' => 'Warung Uji',
            'description' => 'Deskripsi uji',
            'active' => 1,
            'image' => UploadedFile::fake()->image('warung.jpg'),
        ])->assertSessionHasNoErrors();

        $newStall = Stall::where('name', 'Warung Uji')
            ->firstOrFail();

        Storage::disk('public')->assertExists(
            $newStall->image_path
        );

        $this->get(route('manajer.catalog.stall', $newStall))
            ->assertOk();

        // Menambahkan produk makanan.
        $categoryId = FoodCategory::firstOrFail()->id;

        $this->post(route('manajer.catalog.product.save', $newStall), [
            'name' => 'Camilan Uji',
            'price' => 5000,
            'active' => 1,
            'food_category_id' => $categoryId,
            'image' => UploadedFile::fake()->image('menu.png'),
        ])->assertSessionHasNoErrors();

        $product = $newStall->products()->firstOrFail();

        Storage::disk('public')->assertExists(
            $product->image_path
        );

        // Pengunjung melihat katalog warung.
        $this->actingAs($visitor)
            ->get(route('pengunjung.food.stall', $newStall))
            ->assertOk()
            ->assertSee('Camilan Uji');

        // Menambahkan produk ke keranjang.
        $this->post(route('pengunjung.food.cart', $newStall), [
            'quantities' => [
                $product->id => 2,
            ],
        ])->assertSessionHasNoErrors();

        // Menghapus jumlah produk dari keranjang.
        $this->post(route('pengunjung.food.cart', $newStall), [
            'quantities' => [
                $product->id => 0,
            ],
        ])->assertSessionHasNoErrors();

        $this->get(route('pengunjung.food.stall', $newStall))
            ->assertDontSee('Pesan lewat WhatsApp');

        // Menambahkan produk kembali.
        $this->post(route('pengunjung.food.cart', $newStall), [
            'quantities' => [
                $product->id => 3,
            ],
        ])->assertSessionHasNoErrors();

        // Checkout makanan dilanjutkan ke WhatsApp.
        $checkout = $this->post(
            route('pengunjung.food.checkout', $newStall),
            [
                'price' => 1,
                'whatsapp_consent' => '1',
            ]
        )->assertRedirect();

        $order = FoodOrder::firstOrFail();

        $this->assertStringStartsWith(
            'https://wa.me/6200000000000?text=',
            $checkout->headers->get('Location')
        );

        $this->assertSame(
            15000,
            (int) $order->total
        );

        $this->get(route('pengunjung.food.show', $order))
            ->assertOk()
            ->assertSee($order->code);

        // Pengunjung mengirim komentar.
        $this->actingAs($visitor)
            ->post(route('pengunjung.comments.store'), [
                'category' => 'saran',
                'body' => 'Mohon tambahkan penunjuk arah.',
            ])
            ->assertSessionHasNoErrors();

        $comment = Comment::firstOrFail();

        // Manajer membalas komentar.
        $this->actingAs($manager)
            ->post(route('manajer.comments.reply', $comment), [
                'body' => 'Terima kasih atas sarannya.',
            ])
            ->assertSessionHasNoErrors();

        // Pengunjung dapat melihat balasan.
        $this->actingAs($visitor)
            ->get(route('pengunjung.comments'))
            ->assertOk()
            ->assertSee('Terima kasih atas sarannya.');

        // Pengunjung lain tidak dapat melihat komentar pribadi.
        $this->actingAs(User::factory()->create())
            ->get(route('pengunjung.comments'))
            ->assertOk()
            ->assertDontSee('Mohon tambahkan penunjuk arah.');
    }
}
