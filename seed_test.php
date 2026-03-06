<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$billing = \App\Models\Skill::create(['name' => 'Billing']);
\App\Models\Skill::create(['name' => 'Technical']);

$agent = \App\Models\Agent::create([
    'name' => 'Alice',
    'email' => 'alice@test.com',
    'max_capacity' => 5,
    'is_active' => true,
]);
$agent->skills()->attach($billing->id);
echo "Seeded: skill id={$billing->id}, agent id={$agent->id}\n";
