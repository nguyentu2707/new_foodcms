<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:create-admin-user')]
#[Description('Tạo người dùng quản trị viên (admin)')]
class CreateAdminUser extends Command
{
    /**
     * Thực thi lệnh console.
     */
    /**
     * Thực thi lệnh console.
     */
    public function handle()
    {
        $email = $this->ask('Nhập email của Admin:');
        
        $user = \App\Models\User::where('email', $email)->first();
        
        if ($user) {
            $user->update(['is_admin' => true, 'is_premium' => true]);
            $this->info("Đã thăng cấp tài khoản {$user->name} ({$email}) thành Admin thành công!");
            return Command::SUCCESS;
        }
        
        $name = $this->ask('Người dùng không tồn tại. Nhập tên hiển thị để tạo mới:');
        $username = $this->ask('Nhập username:');
        $password = $this->secret('Nhập mật khẩu:');
        
        $user = \App\Models\User::create([
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => \Illuminate\Support\Facades\Hash::make($password),
            'is_premium' => true,
            'is_admin' => true,
        ]);
        
        $this->info("Đã tạo mới tài khoản Admin {$name} ({$email}) thành công!");
        return Command::SUCCESS;
    }
}
