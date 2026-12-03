<?php

namespace App\Services;

use App\Models\MemberApprovalLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class MemberApprovalService
{
    /**
     * Verify that $actor is allowed to review $applicant.
     */
    public function authorizeReviewer(User $actor, User $applicant): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        if (!$actor->isApprover() || !$actor->is_active) {
            throw new AuthorizationException('You are not authorized to review member applications.');
        }

        if (!$applicant->parish_id || !$actor->canManageParish((int) $applicant->parish_id)) {
            throw new AuthorizationException('You are only authorized to review applications from your assigned parishes.');
        }
    }

    /**
     * Approve a pending (or reopened) member application inside a DB transaction.
     */
    public function approve(User $applicant, User $actor): User
    {
        $this->authorizeReviewer($actor, $applicant);

        $updated = DB::transaction(function () use ($applicant, $actor) {
            $locked = User::whereKey($applicant->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status === 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been approved.',
                ]);
            }

            $previous = $locked->approval_status;

            $locked->forceFill([
                'approval_status'  => 'approved',
                'approved_by'      => $actor->id,
                'approved_at'      => now(),
                'rejected_by'      => null,
                'rejected_at'      => null,
                'rejection_reason' => null,
            ])->save();

            MemberApprovalLog::create([
                'user_id'         => $locked->id,
                'actor_id'        => $actor->id,
                'previous_status' => $previous,
                'new_status'      => 'approved',
                'reason'          => null,
            ]);

            return $locked;
        });

        $this->notifySafe(
            $updated,
            'Your IBNCC Account Has Been Approved',
            "Dear {$updated->name},\n\nYour IBNCC account has been approved. You can now log in and access the community.\n\nWarm regards,\nIBNCC Team"
        );

        return $updated;
    }

    /**
     * Reject an application with a mandatory reason inside a DB transaction.
     */
    public function reject(User $applicant, User $actor, string $reason): User
    {
        $this->authorizeReviewer($actor, $applicant);

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        $updated = DB::transaction(function () use ($applicant, $actor, $cleanReason) {
            $locked = User::whereKey($applicant->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status === 'rejected') {
                throw ValidationException::withMessages([
                    'status' => 'This application has already been rejected.',
                ]);
            }

            $previous = $locked->approval_status;

            $locked->forceFill([
                'approval_status'  => 'rejected',
                'rejected_by'      => $actor->id,
                'rejected_at'      => now(),
                'rejection_reason' => $cleanReason,
            ])->save();

            MemberApprovalLog::create([
                'user_id'         => $locked->id,
                'actor_id'        => $actor->id,
                'previous_status' => $previous,
                'new_status'      => 'rejected',
                'reason'          => $cleanReason,
            ]);

            return $locked;
        });

        $this->notifySafe(
            $updated,
            'IBNCC Registration Status Update',
            "Dear {$updated->name},\n\nYour registration has not been approved. Please review the reason below or contact the administration for assistance.\n\nReason: {$cleanReason}\n\nWarm regards,\nIBNCC Team"
        );

        return $updated;
    }

    /**
     * Admin-only: Reopen a rejected application back to pending for reconsideration.
     */
    public function reopen(User $applicant, User $admin, ?string $note = null): User
    {
        if (!$admin->isAdmin()) {
            throw new AuthorizationException('Only Super Admin can reopen rejected applications.');
        }

        return DB::transaction(function () use ($applicant, $admin, $note) {
            $locked = User::whereKey($applicant->id)->lockForUpdate()->firstOrFail();

            if ($locked->approval_status !== 'rejected') {
                throw ValidationException::withMessages([
                    'status' => 'Only rejected applications can be reopened.',
                ]);
            }

            $previous = $locked->approval_status;

            $locked->forceFill([
                'approval_status'  => 'pending',
                'rejected_by'      => null,
                'rejected_at'      => null,
                'rejection_reason' => null,
            ])->save();

            MemberApprovalLog::create([
                'user_id'         => $locked->id,
                'actor_id'        => $admin->id,
                'previous_status' => $previous,
                'new_status'      => 'pending',
                'reason'          => $note ? trim($note) : 'Reopened by Super Admin for reconsideration.',
            ]);

            return $locked;
        });
    }

    /**
     * Notify newly registered applicant that their registration is awaiting verification.
     */
    public function notifyRegistrationSubmitted(User $applicant): void
    {
        $this->notifySafe(
            $applicant,
            'IBNCC Registration Submitted — Pending Verification',
            "Dear {$applicant->name},\n\nYour registration has been submitted and is awaiting verification by your parish approval team. You will be notified once your account has been reviewed.\n\nWarm regards,\nIBNCC Team"
        );
    }

    /**
     * Send email safely without breaking the registration or approval transaction if SMTP fails.
     */
    protected function notifySafe(User $user, string $subject, string $body): void
    {
        if (empty($user->email)) {
            return;
        }

        try {
            Mail::raw($body, function ($message) use ($user, $subject) {
                $message->to($user->email)->subject($subject);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
