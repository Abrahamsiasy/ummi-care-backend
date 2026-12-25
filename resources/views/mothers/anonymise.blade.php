@extends('layouts.app')
@section('title', __('mothers.anonymise_list'))
@section('content')
    <x-card :title="__('mothers.anonymise_list')">
        <x-table :headers="[__('mothers.number'), __('mothers.name'), '']" :empty="$mothers->isEmpty()">
            @foreach ($mothers as $mother)
                <tr>
                    <td>{{ $mother->mother_number }}</td>
                    <td>{{ $mother->displayName() }}</td>
                    <td>
                        <form method="POST" action="{{ route('mothers.anonymise', $mother) }}">
                            @csrf
                            <select class="form-select mb-2" name="clinical_lead_id" required>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}">{{ $lead->displayName() }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-danger btn-sm">{{ __('mothers.anonymise') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
@endsection
