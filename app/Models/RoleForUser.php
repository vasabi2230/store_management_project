<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleForUser extends Model
{
        protected $table = 'tbl_role_forUser'; 
        protected $fillable = ['name', 'description'];
        public $timestamps = false;
}   
