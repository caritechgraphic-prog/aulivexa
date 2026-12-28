<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command("aulivexa:billing")->daily()->withoutOverlapping();
