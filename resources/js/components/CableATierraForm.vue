<template>
    <div class="min-h-screen bg-gray-100 py-6">
        <form @submit.prevent="submitForm" class="w-[90vw] mx-auto space-y-6">

            <!-- ═══ BLOQUE 1 — Barra superior ═══ -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <button type="button" @click="$emit('close')"
                        class="text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-lg hover:bg-gray-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="form.publicado = !form.publicado"
                            class="relative inline-flex h-6 w-11 flex-shrink-0 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-[#fc5648] focus:ring-offset-2"
                            :class="form.publicado ? 'bg-[#fc5648]' : 'bg-gray-200'">
                            <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                :class="form.publicado ? 'translate-x-6' : 'translate-x-1'"/>
                        </button>
                        <span class="text-sm font-semibold transition-colors"
                            :class="form.publicado ? 'text-[#fc5648]' : 'text-gray-400'">
                            {{ form.publicado ? 'Publicado' : 'Borrador' }}
                        </span>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span v-if="saveStatus === 'success'"
                        class="text-sm text-green-600 font-medium flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        Guardado
                    </span>
                    <button type="button" @click="showPreview = true"
                        class="inline-flex items-center gap-1.5 border border-gray-200 text-gray-500 text-sm font-medium px-4 py-2 rounded-xl hover:bg-gray-50 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        Ver preview
                    </button>
                    <button type="submit" :disabled="saving"
                        class="inline-flex items-center gap-2 bg-gray-900 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-gray-800 transition-colors disabled:opacity-60">
                        <svg v-if="saving" class="animate-spin h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        {{ saving ? 'Guardando…' : 'Guardar cambios' }}
                    </button>
                </div>
            </div>

            <!-- ═══ BLOQUE 2 — Título · Resumen · Portada ═══ -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Col 1: Título, Slug y meta -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Título</label>
                        <input v-model="form.titulo" @input="onTituloInput" type="text"
                            class="w-full text-base font-semibold border-0 border-b border-gray-200 focus:border-[#fc5648] focus:ring-0 pb-2 outline-none placeholder-gray-300"
                            placeholder="Título del artículo"/>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Slug</label>
                        <div class="flex items-center gap-1 border-b border-gray-200 focus-within:border-[#fc5648] pb-1">
                            <span class="text-xs text-gray-400 whitespace-nowrap flex-shrink-0">/cable-a-tierra/</span>
                            <input v-model="form.slug" @input="slugEdited = true" type="text"
                                class="flex-1 text-xs border-0 focus:ring-0 outline-none text-gray-600 min-w-0"/>
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-[10px] font-black uppercase tracking-widest text-gray-400">
                                Autores <span v-if="autores.length" class="font-medium normal-case tracking-normal">({{ autores.length }})</span>
                            </label>
                            <button v-if="autores.length < 10" type="button" @click="addAutor"
                                class="text-[11px] font-semibold text-[#fc5648] hover:text-[#d94439] transition-colors">
                                + Añadir autor
                            </button>
                        </div>
                        <p v-if="!autores.length" class="text-xs text-gray-300">Sin autor (opcional)</p>
                        <div v-for="(autor, i) in autores" :key="autor.key" class="flex items-center gap-3 py-1.5">
                            <div class="relative flex-shrink-0">
                                <label class="block cursor-pointer group" title="Foto del autor (opcional)">
                                    <img v-if="autorFotoSrc(autor)" :src="autorFotoSrc(autor)"
                                        class="w-10 h-10 rounded-full object-cover ring-2 ring-white shadow-sm"/>
                                    <span v-else
                                        class="w-10 h-10 rounded-full border-2 border-dashed border-gray-300 group-hover:border-[#fc5648] text-gray-300 group-hover:text-[#fc5648] flex items-center justify-center transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </span>
                                    <input type="file" accept="image/jpeg,image/jpg,image/png,image/gif"
                                        @change="onAutorFotoChange($event, i)" class="hidden"/>
                                </label>
                                <button v-if="autorFotoSrc(autor)" type="button" @click="removeAutorFoto(i)"
                                    title="Quitar foto"
                                    class="absolute -top-1 -right-1 bg-gray-500 hover:bg-red-500 text-white rounded-full w-4 h-4 flex items-center justify-center text-[9px] leading-none transition-colors">
                                    ✕
                                </button>
                            </div>
                            <div class="flex-1 min-w-0 space-y-1">
                                <input v-model="autor.nombre" type="text" aria-label="Nombre del autor"
                                    class="w-full text-sm border-0 border-b border-gray-200 focus:border-[#fc5648] focus:ring-0 pb-1 outline-none placeholder-gray-300"
                                    placeholder="Nombre del autor (solo el nombre)"/>
                                <input v-model="autor.oficio" type="text" aria-label="Oficio o vínculo con la ciudad"
                                    class="w-full text-xs text-gray-600 border-0 border-b border-gray-200 focus:border-[#fc5648] focus:ring-0 pb-1 outline-none placeholder-gray-300"
                                    placeholder="Oficio o vínculo con la ciudad: arquitecta, vecino de Playa Ancha…"/>
                            </div>
                            <button type="button" @click="removeAutor(i)" title="Quitar autor"
                                class="flex-shrink-0 text-gray-300 hover:text-red-500 transition-colors p-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Fecha</label>
                        <input v-model="form.fecha_publicacion" type="date"
                            class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-[#fc5648] focus:border-transparent"/>
                    </div>
                    <div>
                        <label for="cable-tema" class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Tema</label>
                        <select id="cable-tema" v-model="form.tema_id"
                            class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-[#fc5648] focus:border-transparent">
                            <option value="">Sin tema</option>
                            <option v-for="tema in temas" :key="tema.id" :value="tema.id">{{ tema.nombre }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Video YouTube</label>
                        <input v-model="form.video_youtube" type="text"
                            class="w-full text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:ring-2 focus:ring-[#fc5648] focus:border-transparent"
                            placeholder="URL de YouTube (opcional)"/>
                        <p v-if="youtubeEmbedUrl" class="text-[11px] text-green-600 mt-1">✓ Video detectado</p>
                        <p v-else-if="form.video_youtube" class="text-[11px] text-red-500 mt-1">URL no reconocida</p>
                    </div>
                </div>

                <!-- Col 2: Resumen -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 flex flex-col">
                    <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Resumen</label>
                    <textarea v-model="form.resumen" rows="12"
                        class="flex-1 w-full text-sm border border-gray-200 rounded-xl px-3 py-2 focus:ring-2 focus:ring-[#fc5648] focus:border-transparent resize-none"
                        placeholder="Breve resumen del artículo…"></textarea>
                    <div class="flex items-center justify-between mt-2">
                        <span class="text-[11px] text-gray-400">{{ resumenWords }} palabras</span>
                        <span class="text-[11px] font-medium"
                            :class="resumenCharsLeft < 0 ? 'text-red-500' : resumenCharsLeft < 150 ? 'text-amber-500' : 'text-gray-400'">
                            {{ form.resumen.length }} / 600
                            <span v-if="resumenCharsLeft <= 150" class="ml-1">({{ resumenCharsLeft < 0 ? 0 : resumenCharsLeft }} restantes)</span>
                        </span>
                    </div>
                </div>

                <!-- Col 3: Portadas -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 space-y-5">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Portada (móvil)</label>
                        <div v-if="imagePreview || (isEdit && articulo?.imagen)" class="mb-3">
                            <img :src="imagePreview || `/storage/${articulo.imagen}`"
                                class="w-full aspect-video rounded-xl object-cover"/>
                        </div>
                        <div class="flex items-center gap-3">
                            <label class="inline-flex cursor-pointer">
                                <span class="bg-[#fff0ef] text-[#fc5648] text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-[#fde0de] transition-colors">
                                    {{ imagePreview || (isEdit && articulo?.imagen) ? 'Cambiar' : 'Elegir imagen' }}
                                </span>
                                <input ref="imageInput" type="file" accept="image/jpeg,image/jpg,image/png,image/gif"
                                    @change="handleImageChange" class="hidden"/>
                            </label>
                            <button v-if="imagePreview || (isEdit && articulo?.imagen)"
                                type="button" @click="removeImage"
                                class="text-xs text-gray-400 hover:text-red-500 transition-colors">Quitar</button>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-widest text-gray-400 block mb-2">Portada (desktop)</label>
                        <div v-if="imageDesktopPreview || (isEdit && articulo?.imagen_desktop)" class="mb-3">
                            <img :src="imageDesktopPreview || `/storage/${articulo.imagen_desktop}`"
                                class="w-full aspect-video rounded-xl object-cover"/>
                        </div>
                        <div class="flex items-center gap-3">
                            <label class="inline-flex cursor-pointer">
                                <span class="bg-[#fff0ef] text-[#fc5648] text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-[#fde0de] transition-colors">
                                    {{ imageDesktopPreview || (isEdit && articulo?.imagen_desktop) ? 'Cambiar' : 'Elegir imagen' }}
                                </span>
                                <input ref="imageDesktopInput" type="file" accept="image/jpeg,image/jpg,image/png,image/gif"
                                    @change="handleImageDesktopChange" class="hidden"/>
                            </label>
                            <button v-if="imageDesktopPreview || (isEdit && articulo?.imagen_desktop)"
                                type="button" @click="removeImageDesktop"
                                class="text-xs text-gray-400 hover:text-red-500 transition-colors">Quitar</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ═══ BLOQUE 3 — Galería · Editor · Preview ═══ -->
            <div class="grid gap-6 grid-cols-1 lg:grid-cols-[210px_1fr_190px]">

                <!-- Galería (210px) -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 lg:sticky lg:top-20 lg:self-start lg:overflow-y-auto lg:max-h-[calc(100vh-120px)]">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Imágenes</span>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] text-gray-400">{{ imagenesContenido.length }}/20</span>
                            <label v-if="imagenesContenido.length < 20" title="Añadir imágenes"
                                class="cursor-pointer text-[#fc5648] hover:text-[#d94439] transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"/>
                                </svg>
                                <input type="file" multiple
                                    accept="image/jpeg,image/jpg,image/png,image/gif"
                                    class="hidden"
                                    @change="onNewSlotFileChange"/>
                            </label>
                        </div>
                    </div>
                    <p class="text-[10px] text-gray-400 mb-3 leading-relaxed">
                        El nº indica tras qué párrafo aparece, o vacío para automático
                    </p>

                    <div class="grid grid-cols-2 gap-2">
                        <!-- Slots con imagen -->
                        <template v-for="(slot, i) in imagenesContenido" :key="'slot-' + i">
                            <div class="space-y-1">
                                <div class="relative rounded-lg overflow-hidden bg-gray-100" style="aspect-ratio:1/1">
                                    <img :src="slot.preview" class="w-full h-full object-cover"/>
                                    <div v-if="slot.marcarEliminar"
                                        class="absolute inset-0 bg-red-500 bg-opacity-70 flex items-center justify-center cursor-pointer p-1"
                                        @click="toggleSlotEliminar(i)">
                                        <span class="text-white text-[8px] font-bold text-center leading-tight">
                                            Se borrará · clic p/deshacer
                                        </span>
                                    </div>
                                    <button v-else type="button" @click="toggleSlotEliminar(i)"
                                        class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white rounded-full w-4 h-4 flex items-center justify-center text-[9px] leading-none transition-colors">
                                        ✕
                                    </button>
                                </div>
                                <input v-model="slot.posicion" type="number" min="1"
                                    :max="cantidadParrafos || 999"
                                    placeholder="párrafo (auto)"
                                    class="w-full text-[10px] text-center border border-gray-200 rounded px-1 py-0.5 focus:ring-1 focus:ring-[#fc5648] focus:border-transparent"/>
                            </div>
                        </template>

                        <!-- Slots vacíos -->
                        <template v-for="n in emptySlots" :key="'empty-' + n">
                            <div class="space-y-1">
                                <label :for="'new-slot-' + n"
                                    class="rounded-lg border-2 border-dashed border-gray-300 hover:border-[#fc5648] transition-colors cursor-pointer flex items-center justify-center"
                                    style="aspect-ratio:1/1">
                                    <span class="text-gray-300 text-2xl select-none">+</span>
                                </label>
                                <input :id="'new-slot-' + n" type="file" multiple
                                    accept="image/jpeg,image/jpg,image/png,image/gif"
                                    class="hidden"
                                    @change="onNewSlotFileChange"/>
                                <div class="h-5"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Editor (flex-1) -->
                <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Contenido</span>
                        <div class="flex items-center gap-3">
                            <span class="text-[10px] text-gray-400">{{ contenidoWords }} palabras</span>
                            <span class="text-[10px] font-medium"
                                :class="contenidoCharsLeft < 0 ? 'text-red-500' : contenidoCharsLeft < 5000 ? 'text-amber-500' : 'text-gray-400'">
                                {{ contenidoChars.toLocaleString('es-CL') }} / 50 000
                                <span v-if="contenidoCharsLeft <= 5000" class="ml-1">({{ contenidoCharsLeft < 0 ? 0 : contenidoCharsLeft }} restantes)</span>
                            </span>
                        </div>
                    </div>
                    <div ref="quillEditor" class="border border-gray-200 rounded-xl overflow-hidden"></div>
                </div>

                <!-- Preview (190px, solo desktop) -->
                <div class="hidden lg:flex flex-col bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sticky top-20 self-start overflow-y-auto max-h-[calc(100vh-120px)]">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-400">Dónde quedarán</span>
                        <span class="text-[10px] text-gray-400">{{ blocksPreview.length }}</span>
                    </div>

                    <div class="space-y-0.5 flex-1 min-h-0">
                        <template v-for="(block, i) in blocksPreview" :key="'block-' + i">
                            <div class="flex items-start gap-1.5 py-1">
                                <span class="flex-shrink-0 rounded-full bg-[#fc5648] text-white font-bold flex items-center justify-center"
                                    :class="(i + 1) > 9 ? 'w-6 h-6 text-[7px]' : 'w-5 h-5 text-[9px]'">
                                    {{ i + 1 }}
                                </span>
                                <span class="text-[10px] text-gray-500 leading-snug">
                                    {{ block.length > 80 ? block.slice(0, 80) + '…' : block }}
                                </span>
                            </div>
                            <template v-if="computedImagesByBlock[i + 1]">
                                <div v-for="img in computedImagesByBlock[i + 1]" :key="'bi-' + i + '-' + img.idx"
                                    class="ml-6 my-1" :class="img.auto ? 'opacity-50' : ''">
                                    <img :src="img.preview" class="h-14 w-full object-cover rounded-lg"/>
                                    <span v-if="img.auto" class="text-[9px] text-gray-400">auto</span>
                                </div>
                            </template>
                        </template>

                        <template v-if="imagesAtEnd.length > 0">
                            <div class="flex items-center gap-1 pt-2 border-t border-gray-100 mt-2">
                                <span class="text-[10px] text-gray-400">↓ Al final del artículo</span>
                            </div>
                            <div v-for="img in imagesAtEnd" :key="'end-' + img.idx" class="mt-1">
                                <img :src="img.preview" class="h-14 w-full object-cover rounded-lg"/>
                            </div>
                        </template>
                    </div>

                    <p class="text-[9px] text-gray-400 mt-3 border-t border-gray-100 pt-3 leading-relaxed">
                        ↓ aparece después del bloque. Sin nº → automático.
                    </p>
                </div>

            </div>
        </form>

        <!-- ═══ MODAL PREVIEW ═══ -->
        <Teleport to="body">
            <div v-if="showPreview"
                class="fixed inset-0 bg-black bg-opacity-70 z-50 overflow-y-auto flex items-start justify-center py-8 px-4"
                @click.self="showPreview = false">
                <div class="w-full max-w-3xl bg-white rounded-2xl shadow-2xl overflow-hidden">

                    <!-- Barra de preview -->
                    <div class="bg-gray-900 px-6 py-3 flex items-center justify-between sticky top-0 z-10">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="w-2 h-2 rounded-full flex-shrink-0"
                                :class="form.publicado ? 'bg-green-400' : 'bg-yellow-400'"/>
                            <span class="text-gray-300 font-medium">Preview</span>
                            <span class="text-gray-500">—</span>
                            <span :class="form.publicado ? 'text-green-400' : 'text-yellow-400'">
                                {{ form.publicado ? 'Publicado' : 'Borrador' }}
                            </span>
                        </div>
                        <button type="button" @click="showPreview = false"
                            class="text-gray-400 hover:text-white transition-colors p-1 rounded">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <!-- Contenido del artículo -->
                    <div class="p-8 lg:p-12">
                        <p class="text-xs font-black uppercase tracking-widest text-[#fc5648] mb-5">Cable a Tierra</p>

                        <h1 class="text-3xl lg:text-4xl font-black text-gray-900 leading-tight mb-5">
                            {{ form.titulo || 'Sin título' }}
                        </h1>

                        <div class="mb-8 pb-8 border-b border-gray-100">
                            <div v-if="autoresValidos.length" class="flex flex-wrap items-center gap-x-5 gap-y-3 mb-3">
                                <div v-for="autor in autoresValidos" :key="'pa-' + autor.key" class="flex items-center gap-2">
                                    <img v-if="autorFotoSrc(autor)" :src="autorFotoSrc(autor)"
                                        class="w-10 h-10 rounded-full object-cover"/>
                                    <span class="text-sm font-medium text-gray-600">{{ autor.nombre.trim() }}</span>
                                </div>
                            </div>
                            <span v-if="form.fecha_publicacion" class="text-sm text-gray-400">{{ formatPreviewDate(form.fecha_publicacion) }}</span>
                        </div>

                        <p v-if="form.resumen"
                            class="text-lg text-gray-600 leading-relaxed mb-8 pl-4 border-l-4 border-[#fc5648] italic">
                            {{ form.resumen }}
                        </p>

                        <div v-if="youtubeEmbedUrl" class="mb-8 rounded-xl overflow-hidden" style="aspect-ratio:16/9">
                            <iframe :src="youtubeEmbedUrl" class="w-full h-full" frameborder="0"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen/>
                        </div>

                        <div class="prose prose-lg max-w-none
                            prose-headings:font-black prose-headings:text-gray-900
                            prose-p:text-gray-700 prose-p:leading-relaxed
                            prose-a:text-[#fc5648] prose-a:no-underline hover:prose-a:underline
                            prose-img:rounded-xl prose-img:mx-auto prose-img:my-6
                            prose-blockquote:border-[#fc5648] prose-blockquote:text-gray-500"
                            v-html="previewContenidoNumbered"/>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>

<script>
import axios from 'axios';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

export default {
    name: 'CableATierraForm',
    props: {
        articulo: { type: Object, default: null }
    },
    emits: ['close', 'saved', 'refreshed'],
    data() {
        return {
            form: {
                titulo: '',
                slug: '',
                resumen: '',
                contenido: '',
                video_youtube: '',
                fecha_publicacion: new Date().toISOString().split('T')[0],
                publicado: true,
                tema_id: '',
            },
            temas: [],
            slugEdited: false,
            imageFile: null,
            imagePreview: null,
            imageDesktopFile: null,
            imageDesktopPreview: null,
            quillInstance: null,
            saving: false,
            saveStatus: null,
            savedArticuloId: null,
            showPreview: false,
            imagenesContenido: [],
            autores: [], // {key, nombre, oficio, foto (path guardado), fotoFile, fotoPreview}
            autorKeySeq: 0,
        };
    },
    computed: {
        isEdit() {
            return this.articulo !== null || this.savedArticuloId !== null;
        },
        currentArticuloId() {
            return this.articulo?.id ?? this.savedArticuloId;
        },
        youtubeEmbedUrl() {
            const url = this.form.video_youtube?.trim();
            if (!url) return null;
            const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
            return match ? `https://www.youtube.com/embed/${match[1]}` : null;
        },
        autoresValidos() {
            return this.autores.filter(a => a.nombre.trim());
        },
        cantidadParrafos() {
            const matches = this.form.contenido.match(/<\/(p|h[1-6]|li)>/gi);
            return matches ? matches.length : 0;
        },
        resumenWords() {
            const t = this.form.resumen.trim();
            return t ? t.split(/\s+/).length : 0;
        },
        resumenCharsLeft() {
            return 600 - this.form.resumen.length;
        },
        contenidoWords() {
            const text = this.form.contenido.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            return text ? text.split(/\s+/).length : 0;
        },
        contenidoChars() {
            return this.form.contenido.replace(/<[^>]+>/g, '').length;
        },
        contenidoCharsLeft() {
            return 50000 - this.contenidoChars;
        },
        emptySlots() {
            const filled = this.imagenesContenido.length;
            if (filled >= 20) return 0;
            return Math.min(2, 20 - filled);
        },
        blocksPreview() {
            const html = this.form.contenido;
            if (!html) return [];
            const blocks = [];
            const re = /<(?:p|h[1-6]|li)(?:[^>]*)>([\s\S]*?)<\/(?:p|h[1-6]|li)>/gi;
            let match;
            while ((match = re.exec(html)) !== null) {
                const text = match[1].replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').trim();
                if (text) blocks.push(text);
            }
            return blocks;
        },
        computedImagesByBlock() {
            const total = this.cantidadParrafos;
            const result = {};
            const active = this.imagenesContenido.filter(img => img.preview && !img.marcarEliminar);
            const withPos = active.filter(img => img.posicion && Number(img.posicion) <= total);
            const autoImgs = active.filter(img => !img.posicion);

            withPos.forEach(img => {
                const p = Number(img.posicion);
                if (!result[p]) result[p] = [];
                result[p].push({ ...img, idx: this.imagenesContenido.indexOf(img), auto: false });
            });

            if (autoImgs.length > 0 && total > 0) {
                const intervalo = Math.floor(total / (autoImgs.length + 1));
                autoImgs.forEach((img, i) => {
                    const pos = Math.min((i + 1) * (intervalo || 1), total);
                    if (!result[pos]) result[pos] = [];
                    result[pos].push({ ...img, idx: this.imagenesContenido.indexOf(img), auto: true });
                });
            }

            return result;
        },
        imagesAtEnd() {
            const total = this.cantidadParrafos;
            const active = this.imagenesContenido.filter(img => img.preview && !img.marcarEliminar);
            const beyondEnd = active.filter(img => img.posicion && Number(img.posicion) > total);
            const autoNoBlocks = total === 0 ? active.filter(img => !img.posicion) : [];
            return [...beyondEnd, ...autoNoBlocks].map(img => ({
                ...img, idx: this.imagenesContenido.indexOf(img)
            }));
        },
        // Igual que buildContenidoFinal pero usa preview (base64/url) para mostrar imágenes no guardadas aún
        previewContenido() {
            const total = this.cantidadParrafos;
            const active = this.imagenesContenido.filter(s => s.preview && !s.marcarEliminar);
            const withPos = active.filter(s => s.posicion).sort((a, b) => Number(a.posicion) - Number(b.posicion));
            const autoImgs = active.filter(s => !s.posicion);

            const byBlock = {};
            withPos.forEach(s => {
                const p = Number(s.posicion);
                if (!byBlock[p]) byBlock[p] = [];
                byBlock[p].push(s.url || s.preview);
            });
            if (autoImgs.length > 0 && total > 0) {
                const intervalo = Math.floor(total / (autoImgs.length + 1));
                autoImgs.forEach((s, i) => {
                    const pos = Math.min((i + 1) * (intervalo || 1), total);
                    if (!byBlock[pos]) byBlock[pos] = [];
                    byBlock[pos].push(s.url || s.preview);
                });
            }

            let n = 0;
            let result = this.form.contenido.replace(/<\/(p|h[1-6]|li)>/gi, match => {
                n++;
                const imgs = byBlock[n] || [];
                return match + imgs.map(src =>
                    `<img src="${src}" alt="" style="max-width:100%;height:auto;display:block;margin:1.5rem auto;border-radius:0.75rem;">`
                ).join('');
            });
            if (autoImgs.length > 0 && total === 0) {
                result += autoImgs.map(s =>
                    `<img src="${s.url || s.preview}" alt="" style="max-width:100%;height:auto;display:block;margin:1.5rem auto;border-radius:0.75rem;">`
                ).join('');
            }
            return result;
        },
        previewContenidoNumbered() {
            let n = 0;
            return this.previewContenido.replace(
                /<(p|h[1-6]|li)([^>]*)>/gi,
                (_, tag, attrs) => {
                    n++;
                    return `<${tag}${attrs}><span class="preview-para-num">${n}</span>`;
                }
            );
        },
    },
    mounted() {
        this.initQuill();
        if (this.isEdit) {
            this.loadArticuloData();
        }
        axios.get('/api/temas')
            .then(({ data }) => { this.temas = data; })
            .catch((error) => console.error('Error al cargar temas:', error));
    },
    methods: {
        initQuill() {
            this.quillInstance = new Quill(this.$refs.quillEditor, {
                theme: 'snow',
                placeholder: 'Escriba el contenido del artículo…',
                modules: {
                    toolbar: {
                        container: [
                            ['bold', 'italic', 'underline', 'strike'],
                            [{ header: 2 }, { header: 3 }],
                            ['blockquote'],
                            [{ list: 'ordered' }, { list: 'bullet' }],
                            ['link', 'image'],
                            [{ align: [] }],
                            ['clean'],
                        ],
                        handlers: { image: this.handleQuillImageUpload },
                    },
                },
            });
            this.quillInstance.on('text-change', () => {
                this.form.contenido = this.quillInstance.root.innerHTML;
            });
        },

        handleQuillImageUpload() {
            // Guardar selección ANTES de abrir el file picker (pierde el foco)
            const range = this.quillInstance.getSelection() ?? { index: this.quillInstance.getLength(), length: 0 };
            const input = document.createElement('input');
            input.setAttribute('type', 'file');
            input.setAttribute('accept', 'image/jpeg,image/jpg,image/png,image/gif');
            input.click();
            input.onchange = async () => {
                const file = input.files[0];
                if (!file) return;
                if (file.size > 5 * 1024 * 1024) { alert('La imagen no debe superar los 5MB'); return; }
                try {
                    const fd = new FormData();
                    fd.append('imagen', file);
                    const res = await axios.post('/api/cable-a-tierra/upload-imagen', fd, {
                        headers: { 'Content-Type': 'multipart/form-data' },
                    });
                    this.quillInstance.insertEmbed(range.index, 'image', res.data.url, 'user');
                    this.quillInstance.setSelection(range.index + 1, 'silent');
                } catch (e) {
                    console.error('Error al subir imagen:', e);
                    alert('Error al subir imagen al servidor');
                }
            };
        },

        loadArticuloData() {
            this.form.titulo = this.articulo.titulo || '';
            this.form.slug = this.articulo.slug || '';
            const autores = this.articulo.autores?.length
                ? this.articulo.autores
                : (this.articulo.autor ? [{ nombre: this.articulo.autor, foto: null }] : []);
            this.autores = autores.map(a => this.nuevoAutor(a.nombre, a.foto, a.oficio));
            this.form.resumen = this.articulo.resumen || '';
            this.form.video_youtube = this.articulo.video_youtube || '';
            this.form.fecha_publicacion = this.articulo.fecha_publicacion || new Date().toISOString().split('T')[0];
            this.form.publicado = this.articulo.publicado ?? true;
            this.form.tema_id = this.articulo.tema_id ?? '';
            this.slugEdited = true;

            if (this.articulo.contenido) {
                const { textoSolo, slots } = this.extraerImagenes(this.articulo.contenido);
                this.imagenesContenido = slots;
                this.quillInstance.root.innerHTML = textoSolo;
                this.form.contenido = textoSolo;
            }
        },

        extraerImagenes(html) {
            const slots = [];
            let n = 0;
            // * en lugar de + para que n cuente TODOS los párrafos, no solo los que tienen imágenes
            const textoSolo = html.replace(
                /<\/(p|h[1-6]|li)>((?:\s*<img\b[^>]*\/?>)*)/gi,
                (_, tag, imgGroup) => {
                    n++;
                    if (imgGroup.trim()) {
                        const imgRe = /<img\b[^>]*\/?>/gi;
                        let m;
                        while ((m = imgRe.exec(imgGroup)) !== null) {
                            const src = (m[0].match(/src="([^"]+)"/i) || [])[1];
                            if (src) slots.push({ archivo: null, preview: src, posicion: n, url: src, marcarEliminar: false });
                        }
                    }
                    return `</${tag}>`;
                }
            );
            return { textoSolo, slots };
        },

        formatPreviewDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr + 'T00:00:00');
            return d.toLocaleDateString('es-CL', { day: 'numeric', month: 'long', year: 'numeric' });
        },

        generarSlug(titulo) {
            return titulo
                .toLowerCase()
                .normalize('NFD')
                .replace(/[̀-ͯ]/g, '')
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        },

        onTituloInput() {
            if (!this.slugEdited) {
                this.form.slug = this.generarSlug(this.form.titulo);
            }
        },

        nuevoAutor(nombre = '', foto = null, oficio = '') {
            return { key: ++this.autorKeySeq, nombre: nombre || '', oficio: oficio || '', foto, fotoFile: null, fotoPreview: null };
        },

        addAutor() {
            if (this.autores.length < 10) this.autores.push(this.nuevoAutor());
        },

        removeAutor(i) {
            this.autores.splice(i, 1);
        },

        autorFotoSrc(autor) {
            return autor.fotoPreview || (autor.foto ? `/storage/${autor.foto}` : null);
        },

        onAutorFotoChange(event, i) {
            const file = event.target.files[0];
            event.target.value = '';
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) { alert('Máximo 2MB'); return; }
            if (!['image/jpeg', 'image/jpg', 'image/png', 'image/gif'].includes(file.type)) {
                alert('Solo JPG, PNG o GIF'); return;
            }
            const autor = this.autores[i];
            autor.fotoFile = file;
            const r = new FileReader();
            r.onload = e => { autor.fotoPreview = e.target.result; };
            r.readAsDataURL(file);
        },

        removeAutorFoto(i) {
            const autor = this.autores[i];
            autor.foto = null;
            autor.fotoFile = null;
            autor.fotoPreview = null;
        },

        toggleSlotEliminar(i) {
            this.imagenesContenido[i].marcarEliminar = !this.imagenesContenido[i].marcarEliminar;
        },

        onNewSlotFileChange(event) {
            const files = Array.from(event.target.files);
            for (const file of files) {
                if (this.imagenesContenido.length >= 20) break;
                if (file.size > 5 * 1024 * 1024) {
                    alert(`"${file.name}" supera los 5 MB y fue omitida`);
                    continue;
                }
                const newSlot = { archivo: file, preview: null, posicion: null, url: null, marcarEliminar: false };
                this.imagenesContenido.push(newSlot);
                const idx = this.imagenesContenido.length - 1;
                const reader = new FileReader();
                reader.onload = e => { this.imagenesContenido[idx].preview = e.target.result; };
                reader.readAsDataURL(file);
            }
            event.target.value = '';
        },

        handleImageChange(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) { alert('Máximo 2MB'); this.$refs.imageInput.value = ''; return; }
            if (!['image/jpeg', 'image/jpg', 'image/png', 'image/gif'].includes(file.type)) {
                alert('Solo JPG, PNG o GIF'); this.$refs.imageInput.value = ''; return;
            }
            this.imageFile = file;
            const r = new FileReader();
            r.onload = e => { this.imagePreview = e.target.result; };
            r.readAsDataURL(file);
        },

        removeImage() {
            this.imageFile = null;
            this.imagePreview = null;
            if (this.$refs.imageInput) this.$refs.imageInput.value = '';
        },

        handleImageDesktopChange(event) {
            const file = event.target.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) { alert('Máximo 2MB'); this.$refs.imageDesktopInput.value = ''; return; }
            if (!['image/jpeg', 'image/jpg', 'image/png', 'image/gif'].includes(file.type)) {
                alert('Solo JPG, PNG o GIF'); this.$refs.imageDesktopInput.value = ''; return;
            }
            this.imageDesktopFile = file;
            const r = new FileReader();
            r.onload = e => { this.imageDesktopPreview = e.target.result; };
            r.readAsDataURL(file);
        },

        removeImageDesktop() {
            this.imageDesktopFile = null;
            this.imageDesktopPreview = null;
            if (this.$refs.imageDesktopInput) this.$refs.imageDesktopInput.value = '';
        },

        buildContenidoFinal() {
            const total = this.cantidadParrafos;
            const active = this.imagenesContenido.filter(s => s.url && !s.marcarEliminar);
            const withPos = active.filter(s => s.posicion).sort((a, b) => Number(a.posicion) - Number(b.posicion));
            const autoImgs = active.filter(s => !s.posicion);

            const byBlock = {};
            withPos.forEach(s => {
                const p = Number(s.posicion);
                if (!byBlock[p]) byBlock[p] = [];
                byBlock[p].push(s.url);
            });

            if (autoImgs.length > 0 && total > 0) {
                const intervalo = Math.floor(total / (autoImgs.length + 1));
                autoImgs.forEach((s, i) => {
                    const pos = Math.min((i + 1) * (intervalo || 1), total);
                    if (!byBlock[pos]) byBlock[pos] = [];
                    byBlock[pos].push(s.url);
                });
            }

            let n = 0;
            let result = this.form.contenido.replace(/<\/(p|h[1-6]|li)>/gi, match => {
                n++;
                const imgs = byBlock[n] || [];
                return match + imgs.map(url =>
                    `<img src="${url}" alt="" style="max-width:100%;height:auto;display:block;margin:1.5rem auto;">`
                ).join('');
            });

            if (autoImgs.length > 0 && total === 0) {
                result += autoImgs.map(s =>
                    `<img src="${s.url}" alt="" style="max-width:100%;height:auto;display:block;margin:1.5rem auto;">`
                ).join('');
            }

            return result;
        },

        async submitForm() {
            if (!this.form.titulo.trim()) { alert('El título es obligatorio'); return; }
            if (!this.form.resumen.trim()) { alert('El resumen es obligatorio'); return; }
            if (!this.form.contenido.trim() || this.form.contenido === '<p><br></p>') {
                alert('El contenido es obligatorio'); return;
            }
            if (!this.form.fecha_publicacion) { alert('La fecha es obligatoria'); return; }

            this.saving = true;
            try {
                for (const slot of this.imagenesContenido) {
                    if (slot.archivo && !slot.url && !slot.marcarEliminar) {
                        const fd = new FormData();
                        fd.append('imagen', slot.archivo);
                        const res = await axios.post('/api/cable-a-tierra/upload-imagen', fd, {
                            headers: { 'Content-Type': 'multipart/form-data' },
                        });
                        slot.url = res.data.url;
                    }
                }

                const contenidoFinal = this.buildContenidoFinal();

                const formData = new FormData();
                formData.append('titulo', this.form.titulo);
                formData.append('slug', this.form.slug);
                this.autoresValidos.forEach((autor, i) => {
                    formData.append(`autores[${i}][nombre]`, autor.nombre.trim());
                    formData.append(`autores[${i}][oficio]`, autor.oficio.trim());
                    formData.append(`autores[${i}][foto]`, autor.foto || '');
                    if (autor.fotoFile) formData.append(`autores[${i}][foto_file]`, autor.fotoFile);
                });
                formData.append('resumen', this.form.resumen);
                formData.append('contenido', contenidoFinal);
                formData.append('video_youtube', this.form.video_youtube || '');
                formData.append('fecha_publicacion', this.form.fecha_publicacion);
                formData.append('publicado', this.form.publicado ? '1' : '0');
                formData.append('tema_id', this.form.tema_id || '');
                if (this.imageFile) formData.append('imagen', this.imageFile);
                if (this.imageDesktopFile) formData.append('imagen_desktop', this.imageDesktopFile);

                const url = this.currentArticuloId
                    ? `/api/cable-a-tierra/${this.currentArticuloId}`
                    : '/api/cable-a-tierra';
                if (this.currentArticuloId) formData.append('_method', 'PUT');

                const response = await axios.post(url, formData, { headers: { 'Content-Type': 'multipart/form-data' } });

                // Si era nuevo, guardar el ID para que los próximos guardados sean PUT
                if (!this.currentArticuloId) {
                    this.savedArticuloId = response.data.id;
                    this.form.slug = response.data.slug || this.form.slug;
                }

                // Sincronizar autores con lo guardado (fotos ya subidas → path), sin perder filas vacías
                const guardados = response.data.autores || [];
                this.autoresValidos.forEach((autor, i) => {
                    autor.foto = guardados[i]?.foto ?? null;
                    autor.fotoFile = null;
                });

                this.saveStatus = 'success';
                setTimeout(() => { this.saveStatus = null; }, 3000);
                this.$emit('refreshed');
            } catch (error) {
                console.error('Error al guardar:', error);
                if (error.response?.data?.errors) {
                    alert('Errores:\n' + Object.values(error.response.data.errors).flat().join('\n'));
                } else {
                    alert('Error al guardar el artículo');
                }
            } finally {
                this.saving = false;
            }
        },
    },
};
</script>

<style scoped>
:deep(.ql-toolbar) {
    border-top-left-radius: 0.75rem;
    border-top-right-radius: 0.75rem;
    border-color: #e5e7eb;
}
:deep(.ql-container) {
    min-height: 400px;
    font-size: 14px;
    border-bottom-left-radius: 0.75rem;
    border-bottom-right-radius: 0.75rem;
    border-color: #e5e7eb;
}
:deep(.ql-editor) { min-height: 400px; }

:deep(.preview-para-num) {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 18px;
    height: 18px;
    min-width: 18px;
    border-radius: 50%;
    background: #fc5648;
    color: white;
    font-size: 9px;
    font-weight: 700;
    margin-right: 5px;
    vertical-align: middle;
    line-height: 1;
    flex-shrink: 0;
}
</style>
