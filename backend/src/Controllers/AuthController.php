<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\HttpException;
use App\Request;

final class AuthController
{
    /** POST /api/auth/register {name, email, password} */
    public function register(Request $req): array
    {
        $name = trim((string) ($req->body['name'] ?? ''));
        $email = strtolower(trim((string) ($req->body['email'] ?? '')));
        $password = (string) ($req->body['password'] ?? '');

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
            $errors['name'] = 'Name must be 2 to 60 characters';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {   // bcrypt only reads the first 72 bytes
            $errors['password'] = 'Password must be 8 to 72 characters';
        }
        if ($errors) {
            throw new HttpException(422, 'Please fix the highlighted fields', $errors);
        }

        $pdo = Database::connect();
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            throw new HttpException(409, 'An account with this email already exists', ['email' => 'Email already registered']);
        }

        // password_hash = bcrypt with a random salt built in. We never store or log the password itself.
        $pdo->prepare('INSERT INTO users (email, name, password_hash) VALUES (?,?,?)')
            ->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int) $pdo->lastInsertId();

        return ['token' => Auth::issueToken($id), 'user' => ['id' => $id, 'email' => $email, 'name' => $name]];
    }

    /** POST /api/auth/login {email, password} */
    public function login(Request $req): array
    {
        $email = strtolower(trim((string) ($req->body['email'] ?? '')));
        $password = (string) ($req->body['password'] ?? '');

        $st = Database::connect()->prepare('SELECT id, email, name, password_hash FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();

        // Same message for "no such user" and "wrong password" so attackers cannot probe which emails exist.
        if (!$u || !password_verify($password, $u['password_hash'])) {
            throw new HttpException(401, 'Invalid email or password');
        }
        return ['token' => Auth::issueToken((int) $u['id']), 'user' => ['id' => (int) $u['id'], 'email' => $u['email'], 'name' => $u['name']]];
    }

    /** GET /api/auth/me: lets the frontend restore the session on page load. */
    public function me(Request $req): array
    {
        return ['user' => Auth::require($req, Database::connect())];
    }
}
