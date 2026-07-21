<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\DeliveryMethod;
use App\Models\User;

class DeliveryMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, DeliveryMethod $deliveryMethod): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, DeliveryMethod $deliveryMethod): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, DeliveryMethod $deliveryMethod): bool
    {
        return $this->manage($user);
    }

    public function restore(User $user, DeliveryMethod $deliveryMethod): bool
    {
        return $this->manage($user);
    }

    public function forceDelete(User $user, DeliveryMethod $deliveryMethod): bool
    {
        return $this->manage($user);
    }

    public function reorder(User $user): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can(PermissionName::ManageReferenceData->value);
    }
}
