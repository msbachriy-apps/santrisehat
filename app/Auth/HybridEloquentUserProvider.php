<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use RuntimeException;

class HybridEloquentUserProvider extends EloquentUserProvider
{
    /**
     * Validate a user against the given credentials with hybrid legacy password support.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $plain = $credentials['password'] ?? null;

        if (! is_string($plain) || $plain === '') {
            return false;
        }

        $storedPassword = $user->getAuthPassword();

        // 1. Standard Bcrypt / Argon2id verification
        try {
            if ($this->hasher->check($plain, $storedPassword)) {
                return true;
            }
        } catch (RuntimeException) {
            // Stored password does not use a supported modern hash algorithm (legacy MD5 or plaintext)
        }

        // 2. Legacy check: MD5 or Plaintext
        $isMd5 = (md5($plain) === $storedPassword);
        $isPlain = ($plain === $storedPassword);

        if ($isMd5 || $isPlain) {
            // Re-hash to modern standard hash transparently and save to database
            $newHashedPassword = $this->hasher->make($plain);

            if ($user instanceof User) {
                $user->password = $newHashedPassword;
                $user->save();
            }

            return true;
        }

        return false;
    }
}
