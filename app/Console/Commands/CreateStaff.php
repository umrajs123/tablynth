<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
class CreateStaff extends Command {
 protected $signature='staff:create';
 protected $description='Create a staff login interactively';
 public function handle(): int {
  $name=$this->ask('Name'); $email=$this->ask('Email'); $password=$this->secret('Password');
  if (!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password ?? '')<12) { $this->error('Enter a name, valid email, and password of at least 12 characters.'); return self::FAILURE; }
  if (User::where('email',$email)->exists()) { $this->error('Email already exists.'); return self::FAILURE; }
  User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make($password)]); $this->info('Staff account created.'); return self::SUCCESS;
 }
}
