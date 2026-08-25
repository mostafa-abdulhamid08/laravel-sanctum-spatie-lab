@extends('layouts.app')

@section('title', 'Add Product')

@section('content')
    <a href="{{ route('product.index') }}" class="back-link">&larr; Back to products</a>

    <div class="page-header">
        <h1>Add a Product</h1>
    </div>

    <div class="card">
        <form method="post" action="{{ route('product.store') }}">
            @csrf
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" class="form-control" name="name" placeholder="e.g. Wireless Mouse" value="{{ old('name') }}" required>
            </div>
            <div class="form-group">
                <label for="qty">Quantity</label>
                <input type="number" id="qty" class="form-control" name="qty" placeholder="0" min="0" value="{{ old('qty') }}" required>
            </div>
            <div class="form-group">
                <label for="price">Price</label>
                <input type="number" id="price" class="form-control" name="price" placeholder="0.00" min="0" step="0.01" value="{{ old('price') }}" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" class="form-control" name="description" placeholder="Optional details about this product">{{ old('description') }}</textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Product</button>
                <a href="{{ route('product.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
