@extends('layouts.app')

@section('title', 'Edit Product')

@section('content')
    <a href="{{ route('product.index') }}" class="back-link">&larr; Back to products</a>

    <div class="page-header">
        <h1>Edit Product</h1>
    </div>

    <div class="card">
        <form method="post" action="{{ route('product.update', ['product' => $product]) }}">
            @csrf
            @method('put')
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" class="form-control" name="name" placeholder="e.g. Wireless Mouse" value="{{ old('name', $product->name) }}" required>
            </div>
            <div class="form-group">
                <label for="qty">Quantity</label>
                <input type="number" id="qty" class="form-control" name="qty" placeholder="0" min="0" value="{{ old('qty', $product->qty) }}" required>
            </div>
            <div class="form-group">
                <label for="price">Price</label>
                <input type="number" id="price" class="form-control" name="price" placeholder="0.00" min="0" step="0.01" value="{{ old('price', $product->price) }}" required>
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" class="form-control" name="description" placeholder="Optional details about this product">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="{{ route('product.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
@endsection
