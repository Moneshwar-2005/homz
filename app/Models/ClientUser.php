<?php
class ClientUser extends Model
{
    protected $table = 'client_users';

    public function getActiveStatus()
    {
        return $this->status === 'Active';
    }
}
