<template>
    <div class="revistas-form-container">
        <div
            v-if="show"
            class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
            @click.self="closeModal"
        >
            <div class="relative top-10 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">
                        {{ editMode ? 'Editar Revista' : 'Nueva Revista' }}
                    </h3>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-500">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitForm" enctype="multipart/form-data">
                    <div class="space-y-4">
                        <!-- Título -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Título <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.titulo"
                                type="text"
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :class="{ 'border-red-500': errors.titulo }"
                            />
                            <p v-if="errors.titulo" class="mt-1 text-sm text-red-600">{{ errors.titulo[0] }}</p>
                        </div>

                        <!-- Fecha de Publicación -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Fecha de Publicación <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.fecha_publicacion"
                                type="date"
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                :class="{ 'border-red-500': errors.fecha_publicacion }"
                            />
                            <p v-if="errors.fecha_publicacion" class="mt-1 text-sm text-red-600">{{ errors.fecha_publicacion[0] }}</p>
                        </div>

                        <!-- Número, edición y tema -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <label class="block text-sm font-medium text-gray-700">
                                Número
                                <input v-model="form.numero" type="number" min="1" placeholder="Vacío = especial" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                <span v-if="errors.numero" class="mt-1 block text-red-600">{{ errors.numero[0] }}</span>
                            </label>
                            <label class="block text-sm font-medium text-gray-700">
                                Edición
                                <input v-model="form.edicion" type="text" maxlength="40" placeholder="Abril 2026" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                                <span v-if="errors.edicion" class="mt-1 block text-red-600">{{ errors.edicion[0] }}</span>
                            </label>
                            <label class="block text-sm font-medium text-gray-700">
                                Tema
                                <select v-model="form.tema_id" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Sin tema</option>
                                    <option v-for="tema in temas" :key="tema.id" :value="tema.id">{{ tema.nombre }}</option>
                                </select>
                                <span v-if="errors.tema_id" class="mt-1 block text-red-600">{{ errors.tema_id[0] }}</span>
                            </label>
                            <p class="text-xs text-gray-500 sm:col-span-3">
                                «Edición» es el mes que dice la portada. El tema lo heredan todas las columnas del número.
                            </p>
                        </div>

                        <!-- Publicada -->
                        <div class="p-3 rounded-md border" :class="form.publicada ? 'bg-green-50 border-green-200' : 'bg-amber-50 border-amber-200'">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input v-model="form.publicada" type="checkbox" class="mt-1 h-4 w-4 rounded border-gray-300" />
                                <span>
                                    <span class="block text-sm font-semibold text-gray-800">Publicada (visible en el sitio)</span>
                                    <span class="block text-xs text-gray-600">
                                        Desmárcala mientras el número está en preparación: la revista y sus columnas aprobadas
                                        no se ven hasta que la marques.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <!-- Descripción -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Descripción / tema del número</label>
                            <textarea
                                v-model="form.descripcion"
                                rows="3"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            ></textarea>
                            <p v-if="errors.descripcion" class="mt-1 text-sm text-red-600">{{ errors.descripcion[0] }}</p>
                        </div>

                        <!-- Convocatoria a columnistas -->
                        <div class="p-3 rounded-md border border-gray-200 bg-gray-50">
                            <p class="text-sm font-semibold text-gray-800">Convocatoria a columnistas</p>
                            <p class="text-xs text-gray-600 mb-3">
                                Los marcados pueden escribir para este número desde su escritorio mientras la revista no esté publicada
                                y antes del cierre. Al agregarlos les llega un correo con el tema.
                            </p>

                            <label class="block text-xs font-medium text-gray-700 mb-1">Recibir columnas hasta</label>
                            <input
                                v-model="form.cierre_columnas"
                                type="date"
                                class="w-full sm:w-auto px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="errors.cierre_columnas" class="mt-1 text-sm text-red-600">{{ errors.cierre_columnas[0] }}</p>

                            <div class="mt-3 max-h-48 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1">
                                <label
                                    v-for="columnista in columnistasConCuenta"
                                    :key="columnista.id"
                                    class="flex items-center gap-2 text-sm text-gray-700 px-2 py-1 rounded hover:bg-white cursor-pointer"
                                >
                                    <input v-model="form.convocados" :value="columnista.id" type="checkbox" class="h-4 w-4 rounded border-gray-300" />
                                    {{ columnista.nombre }}
                                </label>
                            </div>
                            <p v-if="columnistasConCuenta.length === 0" class="text-xs text-gray-500 mt-2">
                                Aún no hay columnistas con cuenta. Invítalos desde Columnistas o Solicitudes.
                            </p>
                            <p v-if="errors.convocados" class="mt-1 text-sm text-red-600">{{ errors.convocados[0] }}</p>
                        </div>

                        <!-- PDF -->
                        <fieldset class="p-3 rounded-md border border-gray-200 bg-gray-50">
                            <legend class="text-sm font-medium text-gray-700">PDF de la revista</legend>
                            <label class="block text-xs font-medium text-gray-700">
                                Elegir uno que ya está en el servidor
                                <select v-model="form.pdf" :disabled="!!pdfArchivo" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Sin PDF</option>
                                    <option v-for="archivo in pdfs" :key="archivo" :value="archivo">{{ archivo }}</option>
                                </select>
                            </label>
                            <label class="mt-3 block text-xs font-medium text-gray-700">
                                O subir uno nuevo<span v-if="pdfMaximo"> (máx. {{ pdfMaximo }} MB)</span>
                                <input ref="pdfInput" type="file" accept="application/pdf" @change="elegirPdf" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" />
                            </label>
                            <button v-if="pdfArchivo" type="button" @click="quitarPdf" class="mt-1 text-xs text-gray-500 underline">No subir</button>
                            <p v-if="errors.pdf || errors.pdf_archivo" class="mt-1 text-sm text-red-600">{{ (errors.pdf || errors.pdf_archivo)[0] }}</p>
                        </fieldset>

                        <!-- Portada -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Portada</label>

                            <!-- Preview portada actual (en edición) -->
                            <div v-if="currentPortada && !newPortadaPreview" class="mb-3 flex items-center gap-3 p-2 bg-gray-50 border border-gray-200 rounded">
                                <img :src="`/storage/${currentPortada}`" alt="Portada actual" class="w-16 h-20 object-cover rounded shadow" />
                                <div>
                                    <p class="text-xs font-medium text-gray-600">Portada actual</p>
                                    <button type="button" @click="clearCurrentPortada" class="text-xs text-red-500 underline mt-0.5">Cambiar</button>
                                </div>
                            </div>

                            <!-- Input file -->
                            <div v-if="!currentPortada || newPortadaPreview !== null">
                                <input
                                    ref="portadaInput"
                                    type="file"
                                    accept="image/*"
                                    @change="handlePortadaUpload"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                />
                                <p class="mt-1 text-xs text-gray-500">JPG, PNG, WEBP · máx. 4MB · proporción recomendada 3:4 (retrato)</p>
                            </div>

                            <!-- Preview nueva portada -->
                            <div v-if="newPortadaPreview" class="mt-3 flex items-center gap-3 p-2 bg-green-50 border border-green-200 rounded">
                                <img :src="newPortadaPreview" alt="Nueva portada" class="w-16 h-20 object-cover rounded shadow" />
                                <div>
                                    <p class="text-xs font-semibold text-green-700">Nueva portada lista</p>
                                    <button type="button" @click="resetPortada" class="text-xs text-gray-500 underline mt-0.5">Cambiar</button>
                                </div>
                            </div>

                            <p v-if="errors.portada" class="mt-1 text-sm text-red-600">{{ errors.portada[0] }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" @click="closeModal" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            {{ loading ? 'Guardando...' : (editMode ? 'Actualizar' : 'Guardar') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    name: 'RevistasForm',

    props: {
        show:    { type: Boolean, default: false },
        revista: { type: Object,  default: null  }
    },

    data() {
        return {
            form: {
                titulo: '',
                numero: '',
                edicion: '',
                tema_id: '',
                pdf: '',
                fecha_publicacion: '',
                descripcion: '',
                publicada: true,
                cierre_columnas: '',
                convocados: [],
            },
            columnistas: [],
            temas: [],
            pdfs: [],
            pdfMaximo: null,
            pdfArchivo: null,
            portadaFile: null,
            newPortadaPreview: null,
            currentPortada: null,
            errors: {},
            loading: false,
            editMode: false,
        };
    },

    computed: {
        // Solo se puede convocar a quien tiene cuenta (o ya estaba convocado)
        columnistasConCuenta() {
            return this.columnistas.filter(c => c.user_id || this.form.convocados.includes(c.id));
        }
    },

    watch: {
        show(value) {
            if (value) {
                this.cargarColumnistas();
                this.cargarTemasYPdf();
                if (this.revista) {
                    this.editMode = true;
                    this.fillForm(this.revista);
                } else {
                    this.editMode = false;
                    this.resetForm();
                }
            }
        }
    },

    methods: {
        fillForm(revista) {
            this.form.titulo            = revista.titulo;
            this.form.numero            = revista.numero ?? '';
            this.form.edicion           = revista.edicion || '';
            this.form.tema_id           = revista.tema_id ?? '';
            this.form.pdf               = revista.pdf || '';
            this.pdfArchivo             = null;
            this.form.fecha_publicacion = revista.fecha_publicacion;
            this.form.descripcion       = revista.descripcion || '';
            this.form.publicada         = revista.publicada ?? true;
            this.form.cierre_columnas   = revista.cierre_columnas || '';
            this.form.convocados        = (revista.convocados || []).map(c => c.id);
            this.currentPortada         = revista.portada || null;
            this.newPortadaPreview      = null;
            this.portadaFile            = null;
        },

        resetForm() {
            this.form = { titulo: '', numero: '', edicion: '', tema_id: '', pdf: '', fecha_publicacion: '', descripcion: '', publicada: true, cierre_columnas: '', convocados: [] };
            this.pdfArchivo        = null;
            this.portadaFile       = null;
            this.newPortadaPreview = null;
            this.currentPortada    = null;
            this.errors            = {};
        },

        async cargarColumnistas() {
            try {
                const { data } = await axios.get('/api/columnistas-list');
                this.columnistas = data;
            } catch (error) {
                console.error('Error al cargar columnistas:', error);
            }
        },

        async cargarTemasYPdf() {
            try {
                const [temas, pdfs] = await Promise.all([axios.get('/api/temas'), axios.get('/api/revistas/pdfs')]);
                this.temas = temas.data;
                this.pdfs = pdfs.data.archivos;
                this.pdfMaximo = pdfs.data.maximo_mb;
            } catch (error) {
                console.error('Error al cargar temas y PDF:', error);
            }
        },

        elegirPdf(event) {
            const archivo = event.target.files[0] || null;
            this.errors = { ...this.errors, pdf: null, pdf_archivo: null };
            if (archivo && this.pdfMaximo && archivo.size > this.pdfMaximo * 1024 * 1024) {
                this.quitarPdf();
                this.errors = { ...this.errors, pdf_archivo: [`Pesa más de ${this.pdfMaximo} MB, el máximo del servidor. Súbelo por cPanel a la carpeta Ediciones y elígelo en la lista.`] };
                return;
            }
            this.pdfArchivo = archivo;
        },

        quitarPdf() {
            this.pdfArchivo = null;
            if (this.$refs.pdfInput) this.$refs.pdfInput.value = '';
        },

        handlePortadaUpload(event) {
            const file = event.target.files[0];
            if (!file) return;
            this.portadaFile = file;
            const reader = new FileReader();
            reader.onload = (e) => { this.newPortadaPreview = e.target.result; };
            reader.readAsDataURL(file);
        },

        clearCurrentPortada() {
            this.currentPortada = null;
            this.newPortadaPreview = null;
            this.portadaFile = null;
        },

        resetPortada() {
            this.newPortadaPreview = null;
            this.portadaFile = null;
            if (this.$refs.portadaInput) this.$refs.portadaInput.value = '';
        },

        async submitForm() {
            this.loading = true;
            this.errors  = {};

            try {
                const formData = new FormData();
                formData.append('titulo',            this.form.titulo);
                formData.append('fecha_publicacion', this.form.fecha_publicacion);
                ['numero', 'edicion', 'tema_id', 'pdf'].forEach(campo => formData.append(campo, this.form[campo] ?? ''));
                if (this.pdfArchivo)       formData.append('pdf_archivo', this.pdfArchivo);
                if (this.form.descripcion) formData.append('descripcion', this.form.descripcion);
                if (this.portadaFile)      formData.append('portada', this.portadaFile);
                formData.append('publicada', this.form.publicada ? '1' : '0');
                formData.append('cierre_columnas', this.form.cierre_columnas || '');
                formData.append('convocados_enviado', '1');
                this.form.convocados.forEach(id => formData.append('convocados[]', id));

                let response;
                if (this.editMode) {
                    formData.append('_method', 'PUT');
                    response = await axios.post(`/api/revistas/${this.revista.id}`, formData, {
                        headers: { 'Content-Type': 'multipart/form-data' }
                    });
                } else {
                    response = await axios.post('/api/revistas', formData, {
                        headers: { 'Content-Type': 'multipart/form-data' }
                    });
                }

                this.$emit('success');
                this.closeModal();
            } catch (error) {
                if (error.response?.data?.errors) {
                    this.errors = error.response.data.errors;
                } else {
                    alert('Error al guardar la revista');
                }
                console.error('Error:', error);
            } finally {
                this.loading = false;
            }
        },

        closeModal() {
            this.resetForm();
            this.$emit('close');
        }
    }
};
</script>
