<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageController extends CrudController
{
    protected string $model = ContactMessage::class;
    protected array $searchable = ['name', 'email', 'phone', 'subject', 'message'];
    protected array $filterable = ['is_read'];
    protected array $sortable = ['created_at', 'name', 'id'];
    protected string $defaultSort = 'created_at';
    protected array $exportColumns = ['id' => 'ID', 'created_at' => 'Date', 'name' => 'Name', 'email' => 'Email',
        'phone' => 'Phone', 'subject' => 'Subject', 'message' => 'Message'];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return ['is_read' => 'required|boolean'];
    }

    /** Opening a message marks it as read. */
    public function show(int $id): JsonResponse
    {
        $msg = ContactMessage::findOrFail($id);
        if (! $msg->is_read) {
            $msg->update(['is_read' => true]);
        }

        return response()->json(['data' => $msg]);
    }
}
