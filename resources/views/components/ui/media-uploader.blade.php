@props([
    'name',
    'label' => 'Upload Image',
    'profile' => 'menu',
    'initialUrl' => null,
    'initialGallery' => [],
    'multiple' => false,
    'hint' => null,
    'removeField' => null,
    'retainGalleryField' => 'retain_gallery[]',
])
@php
    $removeName = $removeField ?: ('remove_' . $name);
@endphp

<div
    x-data="taploopMediaUploader({
        name: @js($name),
        profile: @js($profile),
        initialUrl: @js($initialUrl),
        initialGallery: @js($initialGallery),
        multiple: @js((bool) $multiple)
    })"
    class="space-y-2"
>
    <div class="flex items-center justify-between gap-2">
        <label class="block text-xs font-semibold text-[#17221D]">{{ $label }}</label>
        <span class="text-[11px] text-[#66736D]" x-text="spec.label"></span>
    </div>

    {{-- Actual form input holding compressed files --}}
    <input
        type="file"
        name="{{ $multiple ? $name . '[]' : $name }}"
        @if ($multiple) multiple @endif
        accept="image/jpeg,image/png,image/webp"
        x-ref="formInput"
        class="hidden"
    >

    {{-- Picker / mobile camera trigger --}}
    <input
        type="file"
        @if ($multiple) multiple @endif
        accept="image/jpeg,image/png,image/webp"
        x-ref="pickerInput"
        @change="handleFiles($event.target.files)"
        class="hidden"
    >

    @if (! $multiple)
        <input type="hidden" name="{{ $removeName }}" :value="removed ? 1 : 0">
    @else
        <template x-for="(imgPath, idx) in existingGallery" :key="'retain-' + idx">
            <input type="hidden" name="{{ $retainGalleryField }}" :value="imgPath">
        </template>
    @endif

    {{-- Dropzone & Preview --}}
    <div
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragging = false"
        @drop.prevent="onDrop($event)"
        :class="dragging ? 'border-[#176B54] bg-[#176B54]/5' : 'border-[#E4E9E5] bg-[#FFFFFF]'"
        class="rounded-xl border border-dashed p-3.5 transition"
    >
        @if (! $multiple)
            <div x-show="previewUrl" x-cloak class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="h-20 w-24 shrink-0 overflow-hidden rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]">
                    <img :src="previewUrl" alt="Image preview" class="h-full w-full {{ $profile === 'logo' ? 'object-contain p-1' : 'object-cover' }}">
                </div>
                <div class="min-w-0 flex-1 space-y-1.5 text-xs">
                    <div x-show="afterSize" class="inline-flex items-center gap-1.5 rounded-md bg-[#176B54]/10 px-2 py-0.5 font-medium text-[#123C32]">
                        <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i>
                        <span x-text="beforeSize + ' → ' + afterSize + ' ' + ratioText"></span>
                    </div>
                    <p x-show="!afterSize" class="text-[11px] text-[#66736D]">Saved on workspace</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" @click="triggerSelect(false)" class="rounded-lg border border-[#E4E9E5] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#17221D] hover:bg-[#F7F8F6]">Replace</button>
                        <button type="button" x-show="lastRawFile" @click="openEditor()" class="rounded-lg border border-[#E4E9E5] bg-white px-2.5 py-1 text-[11px] font-semibold text-[#17221D] hover:bg-[#F7F8F6]">
                            <i data-lucide="crop" class="mr-1 inline h-3 w-3"></i>Crop / Rotate
                        </button>
                        <button type="button" @click="clearImage()" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">Remove</button>
                    </div>
                </div>
            </div>

            <div x-show="!previewUrl" class="flex flex-col items-center justify-center py-3 text-center">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#F7F8F6] text-[#176B54]">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                </span>
                <p class="mt-2 text-xs font-semibold text-[#17221D]">Drop photo here or select from device</p>
                <p class="mt-0.5 text-[11px] text-[#66736D]">{{ $hint ?: 'Automatically compressed & oriented for fast mobile loading (JPG, PNG, WebP)' }}</p>
                <div class="mt-3 flex flex-wrap justify-center gap-2">
                    <button type="button" @click="triggerSelect(false)" class="rounded-lg bg-[#123C32] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#176B54]">
                        Choose Photo
                    </button>
                    <button type="button" @click="triggerSelect(true)" class="rounded-lg border border-[#E4E9E5] bg-white px-3 py-1.5 text-[11px] font-semibold text-[#17221D] hover:bg-[#F7F8F6] sm:hidden">
                        <i data-lucide="camera" class="mr-1 inline h-3.5 w-3.5"></i> Take Photo
                    </button>
                </div>
            </div>
        @else
            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4" x-show="existingGallery.length || newGalleryPreviews.length">
                    <template x-for="(imgPath, idx) in existingGallery" :key="'ex-' + idx">
                        <div class="group relative overflow-hidden rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]">
                            <img :src="imgPath" alt="Saved gallery photo" class="h-24 w-full object-cover">
                            <button type="button" @click="removeExistingGalleryItem(idx)" class="absolute right-1.5 top-1.5 rounded-md bg-stone-900/80 px-1.5 py-0.5 text-[10px] font-semibold text-white hover:bg-rose-600">Remove</button>
                        </div>
                    </template>
                    <template x-for="(item, idx) in newGalleryPreviews" :key="'new-' + idx">
                        <div class="group relative overflow-hidden rounded-lg border border-[#176B54]/40 bg-[#F7F8F6]">
                            <img :src="item.url" alt="New gallery photo" class="h-24 w-full object-cover">
                            <span class="absolute bottom-1 left-1 rounded bg-stone-900/80 px-1.5 py-0.5 text-[10px] text-white" x-text="item.after"></span>
                            <button type="button" @click="removeNewGalleryItem(idx)" class="absolute right-1.5 top-1.5 rounded-md bg-stone-900/80 px-1.5 py-0.5 text-[10px] font-semibold text-white hover:bg-rose-600">Remove</button>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] text-[#66736D]">{{ $hint ?: 'Select one or multiple property photos (auto-compressed under 400 KB each).' }}</p>
                    <div class="flex gap-2">
                        <button type="button" @click="triggerSelect(false)" class="rounded-lg bg-[#123C32] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#176B54]">Add Photos</button>
                        <button type="button" @click="triggerSelect(true)" class="rounded-lg border border-[#E4E9E5] bg-white px-3 py-1.5 text-[11px] font-semibold text-[#17221D] sm:hidden">Camera</button>
                    </div>
                </div>
            </div>
        @endif

        <div x-show="processing" x-cloak class="mt-2.5">
            <div class="flex items-center justify-between text-[11px] text-[#176B54]">
                <span>Compressing &amp; optimizing image...</span>
                <span x-text="progress + '%'"></span>
            </div>
            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-[#E4E9E5]">
                <div class="h-full bg-[#176B54] transition-all duration-200" :style="'width:' + progress + '%'"></div>
            </div>
        </div>

        <div x-show="errorMsg" x-cloak class="mt-2.5 flex items-center justify-between gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] text-rose-700">
            <span x-text="errorMsg"></span>
            <button type="button" @click="retryLast()" class="shrink-0 font-semibold underline">Retry</button>
        </div>
    </div>

    {{-- Interactive Crop / Rotate / Zoom Modal --}}
    <div x-show="editorOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 p-4">
        <div @click.away="editorOpen = false" class="w-full max-w-md rounded-2xl border border-[#E4E9E5] bg-white p-5 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-[#17221D]">Adjust Image Before Upload</h3>
                <button type="button" @click="editorOpen = false" class="text-xs text-[#66736D] hover:text-[#17221D]">Close</button>
            </div>

            <div class="mt-3 overflow-hidden rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-2">
                <img x-show="cropPreviewUrl" :src="cropPreviewUrl" alt="Edited preview" class="mx-auto max-h-60 rounded-lg object-contain">
            </div>

            <div class="mt-4 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="rotate90()" class="rounded-lg border border-[#E4E9E5] px-3 py-1.5 font-semibold text-[#17221D] hover:bg-[#F7F8F6]">
                        <i data-lucide="rotate-cw" class="mr-1 inline h-3.5 w-3.5"></i> Rotate 90°
                    </button>
                    <label class="flex items-center gap-2 font-medium text-[#17221D]">
                        <input type="checkbox" x-model="useCropAspect" @change="updateEditorPreview()" class="rounded border-[#E4E9E5] text-[#176B54]">
                        <span>Auto Aspect Crop</span>
                    </label>
                </div>

                <div>
                    <div class="flex justify-between text-[11px] font-semibold text-[#66736D]">
                        <span>Zoom</span>
                        <span x-text="zoom.toFixed(1) + 'x'"></span>
                    </div>
                    <input type="range" min="1" max="2.5" step="0.1" x-model.number="zoom" @input="updateEditorPreview()" class="mt-1 w-full accent-[#176B54]">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <span class="text-[11px] text-[#66736D]">Horizontal Shift</span>
                        <input type="range" min="-1" max="1" step="0.1" x-model.number="offsetX" @input="updateEditorPreview()" class="w-full accent-[#176B54]">
                    </div>
                    <div>
                        <span class="text-[11px] text-[#66736D]">Vertical Shift</span>
                        <input type="range" min="-1" max="1" step="0.1" x-model.number="offsetY" @input="updateEditorPreview()" class="w-full accent-[#176B54]">
                    </div>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="editorOpen = false" class="rounded-lg border border-[#E4E9E5] px-3.5 py-2 text-xs font-semibold text-[#17221D]">Cancel</button>
                <button type="button" @click="applyEditor()" class="rounded-lg bg-[#123C32] px-4 py-2 text-xs font-semibold text-white hover:bg-[#176B54]">Apply &amp; Compress</button>
            </div>
        </div>
    </div>
</div>
