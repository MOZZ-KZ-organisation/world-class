<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstructorResource;
use App\Models\Instructor;
use Illuminate\Http\Request;

class InstructorController extends Controller
{
    public function index()
    {
        return InstructorResource::collection(Instructor::all());
    }

    public function show(Instructor $instructor)
    {
        return new InstructorResource($instructor);
    }
}
