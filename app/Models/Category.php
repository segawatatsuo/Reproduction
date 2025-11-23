<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['category', 'category_name'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function productJas()
    {
        return $this->hasMany(ProductJa::class, 'category', 'category_name');
    }
    public function categorizations()
    {
        return $this->hasMany(Categorization::class);
    }
}
