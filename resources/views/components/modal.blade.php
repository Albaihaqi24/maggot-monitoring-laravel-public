@props(['id','title'])
<dialog x-data x-ref="dialog" @open-modal.window="if($event.detail.id===@js($id)) $refs.dialog.showModal()" @click="if($event.target===$refs.dialog) $refs.dialog.close()" class="app-modal" aria-labelledby="{{ $id }}-title">
 <div class="flex items-center justify-between gap-4"><h2 id="{{ $id }}-title">{{ $title }}</h2><button type="button" class="icon-button" aria-label="Tutup dialog" @click="$refs.dialog.close()"><x-icon name="close"/></button></div>
 <div class="mt-4">{{ $slot }}</div>
</dialog>
