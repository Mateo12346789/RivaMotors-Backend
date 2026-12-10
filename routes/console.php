<?php
// Terminal commands: php artisan dealership:admin you@example.com
use App\Models\{Role, User};
use Illuminate\Support\Facades\Artisan;

// creates the first administrator; the password is typed in, so it never ends up in the command history
Artisan::command('dealership:admin {email} {--name=Administrator}', function () {
    $email = $this->argument('email');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Enter a valid email address.');
        return 1;
    }
    if (User::where('email', $email)->exists()) {
        $this->error('Account already exists; no changes made.');
        return 1;
    }
    $password = $this->secret('Password (at least 12 characters)');
    if (strlen($password ?? '') < 12) {
        $this->error('Use at least 12 characters.');
        return 1;
    }
    $this->call('db:seed', ['--class' => 'PermissionsSeeder', '--force' => true]);
    User::create([
        'role_id' => Role::where('name', 'admin')->firstOrFail()->id,
        'first_name' => $this->option('name'),
        'last_name' => '',
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $this->info('Administrator created. Authenticate using POST /api/v1/login.');
})->purpose('Create the first administrator without putting a password in command history');
