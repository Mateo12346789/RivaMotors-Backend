<?php
namespace App\Repositories;

use App\Models\Addition;

// Extras (the Additions table)
class AdditionRepository {
    public function all($onlyActive){
        return Addition::when($onlyActive, fn($query) => $query->where('is_active', 1))
            ->orderBy('id')->get()->toArray();
    }

    public function find($id){
        return Addition::find($id)?->toArray() ?: false;
    }

    public function create($data){
        return Addition::create($data)->id;
    }

    public function update($id, $data){
        Addition::whereKey($id)->update($data);
    }
}
