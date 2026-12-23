<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('infra:generate-metrics')->everyMinute();
