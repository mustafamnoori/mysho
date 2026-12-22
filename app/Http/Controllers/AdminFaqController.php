<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class AdminFaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::query()->ordered()->get();

        return view('admin.faqs.index', compact('faqs'));
    }

    public function create()
    {
        $faq = new Faq([
            'is_published' => true,
            'sort_order' => ((int) Faq::max('sort_order')) + 1,
        ]);

        return view('admin.faqs.create', compact('faq'));
    }

    public function store(Request $request, ActivityLogger $logger)
    {
        $data = $this->validateData($request);

        $faq = Faq::create([
            'question' => trim((string) $data['question']),
            'answer' => trim((string) $data['answer']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ]);

        $logger->created($faq, $faq->question);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'تمت إضافة السؤال بنجاح.');
    }

    public function edit(Faq $faq)
    {
        return view('admin.faqs.edit', compact('faq'));
    }

    public function update(Request $request, Faq $faq, ActivityLogger $logger)
    {
        $data = $this->validateData($request);
        $before = $faq->getAttributes();

        $faq->update([
            'question' => trim((string) $data['question']),
            'answer' => trim((string) $data['answer']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ]);

        $logger->updated($faq, $before, $faq->question);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'تم تحديث السؤال بنجاح.');
    }

    public function destroy(Faq $faq, ActivityLogger $logger)
    {
        $question = $faq->question;
        $faq->delete();

        $logger->deleted($faq, $question);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'تم حذف السؤال بنجاح.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateData(Request $request): array
    {
        return $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string|max:5000',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'is_published' => 'nullable|boolean',
        ], [
            'question.required' => 'يرجى إدخال نص السؤال.',
            'question.max' => 'نص السؤال يجب ألا يتجاوز 255 حرفاً.',
            'answer.required' => 'يرجى إدخال إجابة السؤال.',
            'answer.max' => 'نص الإجابة يجب ألا يتجاوز 5000 حرف.',
            'sort_order.integer' => 'ترتيب العرض يجب أن يكون رقماً صحيحاً.',
        ], [
            'question' => 'السؤال',
            'answer' => 'الإجابة',
            'sort_order' => 'ترتيب العرض',
            'is_published' => 'نشر السؤال',
        ]);
    }
}
