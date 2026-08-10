{{-- Tab switcher removed to separate IPOS Laba and IPOS Detail into different menus --}}

<!-- Download Template Button -->
<div style="display: flex; justify-content: flex-end; margin-bottom: 1rem;">
    <button wire:click="downloadTemplate" class="text-xs text-blue-600 hover:text-blue-800 font-extrabold flex items-center gap-1 bg-transparent border-none cursor-pointer outline-none">
        <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
        <span>Unduh Template Format Standard</span>
    </button>
</div>

<!-- Upload Box -->
<div x-data="{ isDropping: false }" 
     @dragover.prevent="isDropping = true" 
     @dragleave.prevent="isDropping = false" 
     @drop.prevent="isDropping = false"
     style="position: relative; border: 2px dashed #cbd5e1; border-radius: 16px; padding: 3rem 2rem; text-align: center; transition: all 0.3s; margin-bottom: 2rem;"
     :style="{ backgroundColor: isDropping ? '#eff6ff' : 'white', borderColor: isDropping ? '#3b82f6' : '#cbd5e1' }">
    
    <input type="file" wire:model="reportFiles" id="reportFiles" multiple style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 20;">
    
    <div style="display: flex; flex-direction: column; align-items: center; gap: 1rem; pointer-events: none;">
        <div style="padding: 1rem; border-radius: 50%; color: #3b82f6;" :style="{ backgroundColor: isDropping ? '#dbeafe' : '#f1f5f9' }">
            <svg style="width: 2rem; height: 2rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
        </div>
        <div>
            <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #0f172a;">Drag & Drop File Excel</h3>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.25rem;">atau klik untuk memilih satu atau banyak file Excel sekaligus (Maks: 20MB/file)</p>
        </div>
    </div>

    <div wire:loading.flex wire:target="reportFiles" style="position: absolute; inset: 0; background: rgba(255,255,255,0.9); border-radius: 14px; flex-direction: column; align-items: center; justify-content: center; z-index: 10;">
        <svg class="animate-spin" style="width: 2rem; height: 2rem; color: #3b82f6; margin-bottom: 0.5rem;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
        <span style="font-weight: 700; color: #3b82f6; font-size: 0.85rem;">Memproses Berkas...</span>
    </div>
</div>
