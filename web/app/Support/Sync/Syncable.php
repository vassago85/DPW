<?php

namespace App\Support\Sync;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Mark a model as a row that participates in sync (DOMAIN section 3).
 *
 * On every create and update we call nextval('dpw_seq') and write the
 * resulting bigint to the row's `version` column, which is the sync
 * cursor the phone pulls by.
 *
 * Also fills client_created_at / client_updated_at with the server
 * time if the caller did not supply its own (web writes have no device
 * clock, so the server clock is the honest answer).
 *
 * created_by / updated_by are filled from the authenticated user if
 * one is present and the caller has not set them.
 */
trait Syncable
{
    public static function bootSyncable(): void
    {
        static::creating(function (Model $model) {
            $model->setAttribute('version', self::nextSyncVersion());

            $now = now();
            if ($model->getAttribute('client_created_at') === null) {
                $model->setAttribute('client_created_at', $now);
            }
            if ($model->getAttribute('client_updated_at') === null) {
                $model->setAttribute('client_updated_at', $now);
            }

            $user = auth()->user();
            if ($user !== null) {
                if ($model->getAttribute('created_by') === null) {
                    $model->setAttribute('created_by', $user->getKey());
                }
                if ($model->getAttribute('updated_by') === null) {
                    $model->setAttribute('updated_by', $user->getKey());
                }
            }
        });

        static::updating(function (Model $model) {
            $model->setAttribute('version', self::nextSyncVersion());

            $model->setAttribute('client_updated_at', now());

            $user = auth()->user();
            if ($user !== null) {
                $model->setAttribute('updated_by', $user->getKey());
            }
        });
    }

    /**
     * Read one value from the shared dpw_seq. Separate method so tests
     * can swap it out if needed; otherwise it goes straight to the DB.
     */
    public static function nextSyncVersion(): int
    {
        /** @var object{nextval: int|string}|null $row */
        $row = DB::selectOne("SELECT nextval('dpw_seq') AS nextval");

        if ($row === null) {
            throw new \RuntimeException('dpw_seq returned no row; check that migration 2026_12_21_050001_create_dpw_sequence ran.');
        }

        return (int) $row->nextval;
    }
}
