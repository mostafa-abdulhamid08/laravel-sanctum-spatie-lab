@extends('layouts.app')

@section('title', 'Products')

@section('content')
    <div class="page-header">
        <h1>Products</h1>
        <a href="{{ route('product.create') }}" class="btn btn-primary">+ Add Product</a>
    </div>

    <div class="card">
        @if($products->isEmpty())
            <div class="empty-state">
                <p>No products yet.</p>
                <a href="{{ route('product.create') }}" class="btn btn-primary">Add your first product</a>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Name</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Description</th>
                        <th></th>
                    </tr>
                    @foreach($products as $product)
                        <tr>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->qty }}</td>
                            <td>${{ number_format($product->price, 2) }}</td>
                            <td class="description-cell">{{ $product->description ?: '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('product.edit', ['product' => $product]) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="post" action="{{ route('product.destroy', ['product' => $product]) }}" data-confirm="Delete &quot;{{ $product->name }}&quot;? This can't be undone.">
                                        @csrf <!-- Any form you create a POST form in Laravel must contain @ csrf, otherwise you will get a 419 error. -->

                                        @method('delete')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endif
    </div>
@endsection
