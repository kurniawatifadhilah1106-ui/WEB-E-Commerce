<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->unique()->after('email');
        });

        $used = [];
        DB::table('pengguna')->orderBy('id')->get(['id', 'email', 'nama'])->each(function ($user) use (&$used) {
            $base = Str::slug((string) Str::before((string) $user->email, '@'));
            $base = substr($base !== '' ? $base : Str::slug((string) $user->nama), 0, 48);
            $username = $base !== '' ? $base : 'user';
            if (isset($used[$username])) $username = substr($base, 0, 40).'-'.$user->id;
            while (isset($used[$username])) $username = 'user-'.$user->id.'-'.count($used);
            $used[$username] = true;
            DB::table('pengguna')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
