<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('http errors show a custom error page', function (int $status, string $title, string $message) {
    Route::middleware('web')->get('/test-error', fn () => abort($status));

    $this->get('/test-error')
        ->assertStatus($status)
        ->assertSee(__('app.errors.'.$title))
        ->assertSee(__('app.errors.'.$message));
})->with([
    '401' => [401, 'unauthorized', 'unauthorized_message'],
    '403' => [403, 'forbidden', 'forbidden_message'],
    '404' => [404, 'page_not_found', 'not_found_message'],
    '419' => [419, 'page_expired', 'page_expired_message'],
    '429' => [429, 'too_many_requests', 'too_many_requests_message'],
    '500' => [500, 'something_wrong', 'unexpected_error'],
    '503' => [503, 'service_unavailable', 'service_unavailable_message'],
]);

test('server error pages still render for a signed in user when the database is unavailable', function (Closure $fail, int $status, string $title) {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/test-error', $fail);
    $user = User::factory()->teacher()->create();
    DB::beforeExecuting(fn () => throw new RuntimeException('Database unavailable'));

    $this->withSession([Auth::guard('web')->getName() => $user->id])
        ->get('/test-error')
        ->assertStatus($status)
        ->assertSee(__('app.errors.'.$title));
})->with([
    'unhandled exception' => [fn () => User::query()->first(), 500, 'something_wrong'],
    'maintenance' => [fn () => abort(503), 503, 'service_unavailable'],
]);

test('other error pages keep the navigation for a signed in user', function () {
    Route::middleware('web')->get('/test-error', fn () => abort(403));
    $user = User::factory()->student()->create();

    $this->withSession([Auth::guard('web')->getName() => $user->id])
        ->get('/test-error')
        ->assertForbidden()
        ->assertSee($user->name);
});
