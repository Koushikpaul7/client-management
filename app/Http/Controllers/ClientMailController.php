<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendClientMailRequest;
use App\Models\Client;
use App\Services\ActivityLogger;
use App\Services\MailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;

class ClientMailController extends Controller
{
    public function __construct(protected MailService $mailService) {}

    /**
     * Dispatch a manual email to a client with rate limiting (max 10/min per admin).
     */
    public function sendMail(SendClientMailRequest $request, Client $client): RedirectResponse
    {
        $rateLimitKey = 'admin_mail_dispatch:'.session('user_id', $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, 10)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return redirect()->back()
                ->withErrors(['error' => "Rate limit exceeded. You can send a maximum of 10 manual emails per minute. Try again in {$seconds} seconds."]);
        }

        RateLimiter::hit($rateLimitKey, 60);

        $mailLog = $this->mailService->sendCustomMail(
            $client,
            $request->email_subject,
            $request->message_body
        );

        ActivityLogger::log('manual_client_email_sent', 'Client', $client->id, [
            'subject' => $request->email_subject,
            'recipient' => $client->email,
            'status' => $mailLog->status,
        ]);

        return redirect()->back()
            ->with('status', "Email '{$request->email_subject}' dispatched to {$client->email} successfully.");
    }
}
