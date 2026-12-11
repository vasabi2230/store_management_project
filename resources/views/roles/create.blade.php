@extends('layouts.app')
    @section('content')
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-dark">Add Role</h3>
            <a href="{{ route('roles.index') }}" class="btn btn-secondary">Back to Roles</a>
        </div>
        <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <form action="{{route('roles.store')}}" method="POST">
                                @csrf
                                <div class="d-flex row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label fw-semibold">Role Name</label>
                                        <input type="text" class="form-control" id="name" name="name" placeholder="Enter role name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="description" class="form-label fw-semibold">Description</label>
                                        <input type="text" class="form-control" id="description" name="description" placeholder="Enter role description" >
                                    </div>
                                </div>
                                <div>
                                    <button type="submit" class="btn btn-primary">Add Role</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection

