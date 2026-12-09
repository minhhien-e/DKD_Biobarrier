<?php

interface DashboardStatsProvider
{
    /** @return array<string, int> */
    public function getCounts(): array;
}
