<?php

if (!function_exists('current_tenant_id')) {
    function current_tenant_id(): ?int
    {
        return service('tenantContext')->currentId();
    }
}
