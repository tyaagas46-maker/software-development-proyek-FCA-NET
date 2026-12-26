<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tagihan:generate')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Jakarta');