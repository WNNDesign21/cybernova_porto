<?php
// Debug: Simulate what happens in FinancialAnalysis::render() during testing
// Run: php scratch/debug_financial_test.php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Set testing env
config(['database.default' => 'sqlite']);
config(['database.connections.sqlite.database' => ':memory:']);

// Migrate
Artisan::call('migrate', ['--no-interaction' => true, '--force' => true]);

echo "Migration done\n";

// Check tables
$tables = DB::select("SELECT name FROM sqlite_master WHERE type='table'");
echo "Tables: ";
foreach ($tables as $t) echo $t->name . " ";
echo "\n";

// Check if other_incomes is there
$hasOtherIncome = in_array('other_incomes', array_column($tables, 'name'));
echo "other_incomes table exists: " . ($hasOtherIncome ? 'YES' : 'NO') . "\n";
