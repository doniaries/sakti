<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $user = User::findByLoginEmail('septiaiyha@gmail.com');

        if ($user && blank($user->email_resmi)) {
            $user->update([
                'email_resmi' => 'septiajumaidar@sijunjung.go.id',
            ]);
        }
    }

    public function down(): void
    {
        $user = User::findByLoginEmail('septiaiyha@gmail.com');

        if ($user && strtolower((string) $user->email_resmi) === 'septiajumaidar@sijunjung.go.id') {
            $user->update([
                'email_resmi' => null,
            ]);
        }
    }
};
