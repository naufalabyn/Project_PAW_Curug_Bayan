<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Support\Labels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        return view('pengunjung.comments', [
            'comments' => $request->user()->comments()->with('replies.author')->latest('id')->paginate(10),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['category' => ['required', Rule::in(array_keys(Labels::COMMENTS))], 'body' => 'required|string|min:5|max:2000']);
        $request->user()->comments()->create($data + ['status' => 'new']);

        return back()->with('success', 'Pesan dikirim ke pengelola.');
    }

    public function manage()
    {
        return view('manajer.comments', ['comments' => Comment::with(['user', 'replies.author'])->latest('id')->paginate(10)]);
    }

    public function reply(Request $request, Comment $comment)
    {
        $data = $request->validate(['body' => 'required|string|min:3|max:2000']);
        DB::transaction(function () use ($request, $comment, $data) {
            $comment->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
            $comment->update(['status' => 'answered']);
        });

        return back()->with('success', 'Balasan telah dikirim.');
    }
}
