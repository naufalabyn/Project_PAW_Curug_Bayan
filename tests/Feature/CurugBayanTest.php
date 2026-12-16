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

    private function account(string $role): User
    {
        return User::where('role', $role)->firstOrFail();
    }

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
        $this->actingAs($visitor)->post(route('pengunjung.book.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();
        $order = TicketOrder::latest('id')->firstOrFail();
        $this->assertSame($category->price * 2, (int) $order->total);
        $this->assertSame('unpaid', $order->status);
        $this->post(route('pengunjung.book.store'), $payload)->assertRedirect(route('pengunjung.tickets.show', $order));
        $this->assertSame(1, TicketOrder::where('checkout_key', $payload['checkout_key'])->count());

        return $order;
    }

    public function test_public_pages_registration_roles_and_dashboard_menus(): void
    {
        foreach (['landing', 'conditions', 'menu', 'login', 'register'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('landing'))->assertSee('Belum dikonfirmasi')->assertSee('Jelajahi Keindahan');
        $this->get(route('pengunjung.tickets'))->assertRedirect(route('login'));

        $this->post(route('register.submit'), [
            'name' => 'Pengunjung Uji', 'email' => 'uji@example.test', 'password' => 'Pengunjung-Aman42',
            'password_confirmation' => 'Pengunjung-Aman42', 'role' => 'manajer',
        ])->assertRedirect(route('dashboard'));
        $account = User::where('email', 'uji@example.test')->firstOrFail();
        $this->assertSame('pengunjung', $account->role);
        $this->assertTrue(Hash::check('Pengunjung-Aman42', $account->password));
        $this->get(route('manajer.home'))->assertForbidden();
        $this->get(route('loket.home'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('landing'));
        $this->assertGuest();

        $menus = [
            'pengunjung' => ['pengunjung.home', 'pengunjung.book', 'pengunjung.tickets', 'pengunjung.food', 'pengunjung.comments', 'pengunjung.conditions', 'conditions', 'profile'],
            'loket' => ['loket.home', 'loket.recap', 'loket.bookings', 'loket.verify', 'loket.visitors', 'profile'],
            'manajer' => ['manajer.home', 'manajer.sales', 'manajer.reports', 'manajer.visitors', 'manajer.catalog.tickets',
                'manajer.catalog.food', 'manajer.catalog.stall', 'manajer.conditions', 'manajer.comments', 'manajer.refunds', 'manajer.settings', 'profile'],
        ];
        foreach ($menus as $role => $routes) {
            $this->post(route('login.submit'), ['email' => "$role@curugbayan.test", 'password' => 'Bayan-Demo!2026'])->assertRedirect(route('dashboard'));
            $this->get(route('dashboard'))->assertRedirect(route("$role.home"));
            foreach ($routes as $route) {
                $this->get(route($route))->assertOk();
            }
            $this->post(route('logout'))->assertRedirect(route('landing'));
        }

        $this->actingAs($this->account('pengunjung'))->patch(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => 'pengunjung@curugbayan.test', 'current_password' => 'Bayan-Demo!2026',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['name' => 'Nama Baru']);
    }

    public function test_demo_qris_issues_a_demo_ticket_without_crediting_revenue(): void
    {
        config(['demo.checkout' => true]);
        $visitor = $this->account('pengunjung');
        $this->actingAs($visitor)->get(route('pengunjung.book'))->assertOk()->assertSee('QRIS Demo');

        $cashOrder = $this->book($visitor, 'cash');
        $this->post(route('pengunjung.tickets.qris-demo', $cashOrder))->assertNotFound();
        $order = $this->book($visitor, DemoCheckout::QRIS);
        $complete = route('pengunjung.tickets.qris-demo', $order);
        $detail = route('pengunjung.tickets.show', $order);
        $pdf = route('pengunjung.tickets.pdf', $order);

        $this->get($detail)->assertOk()->assertSee('Simulasikan pembayaran')->assertSee('data:image/png')->assertDontSee('Unduh tiket PDF');
        $this->get($pdf)->assertForbidden();
        $this->actingAs(User::factory()->create())->post($complete)->assertNotFound();

        $this->actingAs($visitor)->post($complete, ['qris_consent' => '1'])->assertRedirect($detail);
        $this->post($complete, ['qris_consent' => '1'])->assertRedirect($detail);
        $this->assertSame('success', $order->refresh()->status);
        $this->get($detail)->assertSee('Tiket simulasi')->assertSee('Unduh tiket PDF')->assertDontSee('Ajukan pengembalian dana');
        $this->get($pdf)->assertDownload($order->code.'.pdf');
        $this->post(route('pengunjung.tickets.refund', $order), [
            'method' => 'cash', 'reason' => 'Pengajuan pengembalian demo.', 'refund_consent' => '1',
        ])->assertConflict();

        $this->actingAs($this->account('loket'))->get(route('loket.recap'))->assertOk()->assertSee('QRIS Demo');
        $this->actingAs($this->account('manajer'))->get(route('manajer.sales'))->assertOk()->assertDontSee($order->code);
        $this->get(route('manajer.home'))->assertOk()->assertViewHas('revenue', 0);

        config(['demo.checkout' => false]);
        $this->actingAs($visitor)->get(route('pengunjung.book'))->assertDontSee('QRIS Demo');
        $this->post($complete)->assertNotFound();
        $this->get($pdf)->assertForbidden();
    }

    public function test_food_checkout_previews_the_demo_whatsapp_message(): void
    {
        config(['demo.checkout' => true]);
        $stall = Stall::firstOrFail();
        $product = $stall->products()->firstOrFail();
        $this->actingAs($this->account('pengunjung'))->post(route('pengunjung.food.cart', $stall), [
            'quantities' => [$product->id => 2],
        ])->assertSessionHasNoErrors();
        $this->get(route('pengunjung.food.stall', $stall))->assertSee(DemoCheckout::WHATSAPP_NUMBER);

        $checkout = $this->post(route('pengunjung.food.checkout', $stall), ['whatsapp_consent' => '1']);
        $order = FoodOrder::firstOrFail();
        $this->assertSame(DemoCheckout::WHATSAPP_NUMBER, $order->whatsapp_number);
        $checkout->assertRedirect(route('pengunjung.food.show', $order));
        $this->get(route('pengunjung.food.show', $order))->assertOk()
            ->assertSee('Simulasi WhatsApp')->assertSee('Pratinjau pesan')->assertSee($product->name)->assertDontSee('https://wa.me/');
    }

    public function test_ticket_transfer_pdf_and_refund_use_the_verified_payment(): void
    {
        Storage::fake('local');
        $visitor = $this->account('pengunjung');
        $staff = $this->account('loket');
        $manager = $this->account('manajer');
        WebsiteSetting::whereKey(1)->update(['bank_details' => 'Instruksi uji']);
        $order = $this->book($visitor, 'transfer');
        $show = route('pengunjung.tickets.show', $order);
        $pdf = route('pengunjung.tickets.pdf', $order);
        $this->get($show)->assertOk()->assertSee('Instruksi uji')->assertDontSee('data:image/png');
        $this->get($pdf)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($show)->assertNotFound();
        $this->actingAs($staff)->post(route('loket.transactions.verify', $order), [
            'decision' => 'accept', 'action_consent' => '1',
        ])->assertConflict();

        $upload = route('pengunjung.tickets.proof', $order);
        $verify = route('loket.transactions.verify', $order);
        $this->actingAs($visitor)->post($upload, [
            'reference' => 'TF-01', 'proof' => UploadedFile::fake()->create('bukti.php', 1),
        ])->assertSessionHasErrors('proof');
        $this->post($upload, ['reference' => 'TF-01', 'proof' => UploadedFile::fake()->image('bukti.png')])->assertSessionHasNoErrors();
        $this->assertSame('review', $order->refresh()->status);
        $this->actingAs($staff)->get(route('loket.verify'))->assertOk()->assertSee($order->code);
        $this->get(route('loket.transactions.proof', $order))->assertDownload('Pembayaran-'.$order->code.'.png');
        $this->post($verify, [
            'decision' => 'reject', 'note' => 'Bukti tidak cocok.', 'action_consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $order->refresh()->status);
        $this->actingAs($visitor)->get($show)->assertSee('Bukti tidak cocok.');
        $this->post($upload, ['reference' => 'TF-02', 'proof' => UploadedFile::fake()->image('ulang.png')])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post($verify, [
            'decision' => 'accept', 'action_consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->post($verify, ['decision' => 'accept', 'action_consent' => '1'])->assertConflict();

        $this->actingAs($visitor)->get($show)->assertOk()->assertSee('data:image/png');
        $ticketPdf = $this->get($pdf)->assertDownload($order->code.'.pdf');
        $this->assertStringStartsWith('%PDF-', $ticketPdf->getContent());
        $this->post(route('pengunjung.tickets.refund', $order), [
            'method' => 'transfer', 'reason' => 'Ada perubahan jadwal kunjungan.', 'refund_consent' => '1',
        ])->assertSessionHasErrors('destination');
        $this->post(route('pengunjung.tickets.refund', $order), [
            'method' => 'transfer', 'reason' => 'Ada perubahan jadwal kunjungan.',
            'destination' => 'Rekening uji', 'refund_consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->get($pdf)->assertForbidden();
        $refund = $order->refund()->firstOrFail();

        $this->actingAs($staff)->post(route('loket.transactions.redeem', $order), [
            'redeem_consent' => '1',
        ])->assertConflict();
        $this->patch(route('manajer.refunds.update', $refund), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($manager)->get(route('manajer.refunds'))->assertOk()->assertSee($order->code);
        $this->patch(route('manajer.refunds.update', $refund), ['status' => 'processing'])->assertConflict();
        foreach (['approved', 'processing'] as $status) {
            $this->patch(route('manajer.refunds.update', $refund), ['status' => $status])->assertSessionHasNoErrors();
        }
        $this->patch(route('manajer.refunds.update', $refund), [
            'status' => 'completed', 'reference' => 'REF-01', 'proof' => UploadedFile::fake()->image('pengembalian.png'),
        ])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $order->refresh()->status);
        $this->actingAs($visitor)->get(route('refund.proof', $refund))->assertDownload('Bukti-'.$order->code.'.png');
        $this->actingAs(User::factory()->create())->get(route('refund.proof', $refund))->assertNotFound();
    }

    public function test_cash_qr_redemption_and_filtered_reports(): void
    {
        $order = $this->book($this->account('pengunjung'), 'cash');
        $this->actingAs($this->account('loket'))->post(route('loket.transactions.verify', $order), [
            'decision' => 'accept', 'action_consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->get(URL::signedRoute('loket.scan', ['code' => $order->code]))->assertRedirect(route('loket.transactions.show', $order));
        $this->get(route('loket.scan', ['code' => $order->code]))->assertForbidden();
        $this->get(route('loket.transactions.show', $order))->assertOk()->assertSee('Tandai tiket digunakan');
        $this->post(route('loket.transactions.redeem', $order), ['redeem_consent' => '1'])->assertSessionHasNoErrors();
        $this->post(route('loket.transactions.redeem', $order), ['redeem_consent' => '1'])->assertConflict();
        $this->get(route('loket.recap.pdf'))->assertDownload('laporan-curug-bayan.pdf');

        $this->actingAs($this->account('manajer'))->get(route('manajer.sales', ['q' => $order->code, 'month' => today()->month]))->assertOk()->assertSee($order->code);
        $this->get(route('manajer.sales', ['q' => 'tidak-ada']))->assertOk()->assertDontSee($order->code);
        $report = $this->get(route('manajer.sales.excel', ['q' => $order->code]))->assertDownload('laporan-curug-bayan.xlsx');
        $this->assertStringStartsWith('PK', $report->streamedContent());
    }

    public function test_catalog_conditions_whatsapp_and_comment_reply(): void
    {
        Storage::fake('public');
        $visitor = $this->account('pengunjung');
        $manager = $this->account('manajer');

        $this->actingAs($manager)->patch(route('manajer.settings.update'), [
            'operating_status' => 'open', 'hours' => '08.00–16.00', 'whatsapp_number' => '6200000000000',
        ])->assertSessionHasNoErrors();
        $this->post(route('manajer.conditions.update'), [
            'water_level' => 'caution', 'flow' => '1.25', 'weather' => 'Mendung',
            'density_level' => 'safe', 'visitors' => 2, 'capacity' => 20,
        ])->assertSessionHasNoErrors();
        $this->get(route('conditions'))->assertOk()->assertSee('1,25')->assertSee('Mendung')->assertSee('Waspada');

        $this->post(route('manajer.catalog.tickets.save'), ['name' => 'Keluarga', 'price' => 45000, 'active' => 1])->assertSessionHasNoErrors();
        $category = TicketCategory::where('name', 'Keluarga')->firstOrFail();
        $this->post(route('manajer.catalog.tickets.save', $category), ['name' => 'Keluarga', 'price' => 50000, 'active' => 1])->assertSessionHasNoErrors();

        $this->post(route('manajer.catalog.stall.save'), [
            'name' => 'Warung Uji', 'description' => 'Deskripsi uji',
            'active' => 1, 'image' => UploadedFile::fake()->image('warung.jpg'),
        ])->assertSessionHasNoErrors();
        $newStall = Stall::where('name', 'Warung Uji')->firstOrFail();
        Storage::disk('public')->assertExists($newStall->image_path);
        $this->get(route('manajer.catalog.stall', $newStall))->assertOk();
        $categoryId = FoodCategory::firstOrFail()->id;
        $this->post(route('manajer.catalog.product.save', $newStall), [
            'name' => 'Camilan Uji', 'price' => 5000, 'active' => 1, 'food_category_id' => $categoryId,
            'image' => UploadedFile::fake()->image('menu.png'),
        ])->assertSessionHasNoErrors();
        $product = $newStall->products()->firstOrFail();
        Storage::disk('public')->assertExists($product->image_path);

        $this->actingAs($visitor)->get(route('pengunjung.food.stall', $newStall))->assertOk()->assertSee('Camilan Uji');
        $this->post(route('pengunjung.food.cart', $newStall), ['quantities' => [$product->id => 2]])->assertSessionHasNoErrors();
        $this->post(route('pengunjung.food.cart', $newStall), ['quantities' => [$product->id => 0]])->assertSessionHasNoErrors();
        $this->get(route('pengunjung.food.stall', $newStall))->assertDontSee('Pesan lewat WhatsApp');
        $this->post(route('pengunjung.food.cart', $newStall), ['quantities' => [$product->id => 3]])->assertSessionHasNoErrors();
        $checkout = $this->post(route('pengunjung.food.checkout', $newStall), [
            'price' => 1, 'whatsapp_consent' => '1',
        ])->assertRedirect();
        $order = FoodOrder::firstOrFail();
        $this->assertStringStartsWith('https://wa.me/6200000000000?text=', $checkout->headers->get('Location'));
        $this->assertSame(15000, (int) $order->total);
        $this->get(route('pengunjung.food.show', $order))->assertOk()->assertSee($order->code);

        $this->post(route('pengunjung.comments.store'), ['category' => 'saran', 'body' => 'Mohon tambahkan penunjuk arah.'])->assertSessionHasNoErrors();
        $comment = Comment::firstOrFail();
        $this->actingAs($manager)->post(route('manajer.comments.reply', $comment), ['body' => 'Terima kasih atas sarannya.'])->assertSessionHasNoErrors();
        $this->actingAs($visitor)->get(route('pengunjung.comments'))->assertOk()->assertSee('Terima kasih atas sarannya.');
        $this->actingAs(User::factory()->create())->get(route('pengunjung.comments'))->assertOk()->assertDontSee('Mohon tambahkan penunjuk arah.');
    }
}