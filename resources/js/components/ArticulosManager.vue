<template>
    <div class="articulos-manager">
        <!-- Barra de acciones -->
        <div class="mb-4 flex flex-wrap gap-4 items-center">
            <button
                @click="openCreateModal"
                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded"
            >
                Crear Nuevo Artículo
            </button>

            <!-- Buscador -->
            <div class="flex-1 min-w-[16rem]">
                <input
                    v-model="searchQuery"
                    @input="handleSearch"
                    type="text"
                    placeholder="Buscar artículos por título o autor..."
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>
        </div>

        <!-- Filtro por estado -->
        <div class="mb-4 flex flex-wrap gap-2">
            <button
                v-for="opcion in filtrosEstado"
                :key="opcion.valor"
                @click="cambiarEstado(opcion.valor)"
                :class="[
                    'px-3 py-1.5 rounded-full text-sm font-medium border transition-colors',
                    estado === opcion.valor
                        ? 'bg-gray-900 text-white border-gray-900'
                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                ]"
            >
                {{ opcion.texto }}
                <span
                    v-if="opcion.valor === 'enviada' && porRevisar > 0"
                    class="ml-1 inline-flex items-center justify-center rounded-full bg-[#fc5648] text-white text-xs px-1.5 min-w-[1.25rem]"
                >{{ porRevisar }}</span>
            </button>
        </div>

        <!-- Mensaje de éxito -->
        <div
            v-if="successMessage"
            class="bg-green-200 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4"
            role="alert"
        >
            <span class="block sm:inline">{{ successMessage }}</span>
        </div>

        <!-- Loading state -->
        <div v-if="loading" class="text-center py-8">
            <p class="text-gray-500">Cargando artículos...</p>
        </div>

        <!-- Lista de artículos -->
        <ul v-else class="space-y-2">
            <li
                v-for="articulo in articulos"
                :key="articulo.id"
                :class="[
                    'rounded-md p-4 flex flex-wrap gap-3 justify-between items-center',
                    articulo.estado === 'enviada' ? 'bg-amber-50 border border-amber-200' : 'bg-gray-100'
                ]"
            >
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <img
                        v-if="articulo.columnista?.foto"
                        :src="`/storage/${articulo.columnista.foto}`"
                        :alt="articulo.columnista.nombre"
                        class="w-12 h-12 rounded-full object-cover"
                    />
                    <div v-else class="w-12 h-12 rounded-full bg-gray-300 flex items-center justify-center flex-shrink-0">
                        <span class="text-gray-600 text-xl">{{ articulo.columnista?.nombre?.charAt(0) || '?' }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-lg font-semibold text-gray-800">{{ articulo.titulo }}</span>
                            <span :class="['text-xs font-semibold px-2 py-0.5 rounded-full border', etiqueta(articulo).clase]">
                                {{ etiqueta(articulo).texto }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-500">
                            {{ articulo.columnista?.nombre || 'Anónimo' }}
                            · {{ articulo.revista?.titulo || 'Tema libre' }}
                        </p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button
                        v-if="articulo.estado === 'enviada'"
                        @click="abrirRevision(articulo)"
                        class="bg-[#fc5648] hover:bg-[#d94439] text-white font-bold py-1 px-3 rounded text-sm"
                    >
                        Revisar
                    </button>
                    <button
                        v-else
                        @click="abrirRevision(articulo)"
                        class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 font-bold py-1 px-2 rounded text-sm"
                    >
                        Leer
                    </button>
                    <button
                        @click="openEditModal(articulo)"
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-1 px-2 rounded text-sm"
                    >
                        Editar
                    </button>
                    <button
                        @click="deleteArticulo(articulo.id)"
                        class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-sm"
                    >
                        Eliminar
                    </button>
                </div>
            </li>
            <li v-if="articulos.length === 0" class="text-gray-500">
                {{ estado === 'enviada' ? 'No hay columnas esperando revisión.' : 'No hay artículos con este filtro.' }}
            </li>
        </ul>

        <!-- Paginación -->
        <div v-if="pagination.last_page > 1" class="mt-4 flex justify-center gap-2">
            <button
                v-for="page in paginationPages"
                :key="page"
                @click="changePage(page)"
                :class="[
                    'px-4 py-2 border rounded',
                    page === pagination.current_page
                        ? 'bg-blue-500 text-white border-blue-500'
                        : 'bg-white text-gray-700 hover:bg-gray-50'
                ]"
            >
                {{ page }}
            </button>
        </div>

        <!-- Modal de revisión -->
        <div
            v-if="revisando"
            class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
            @click.self="cerrarRevision"
        >
            <div class="relative top-10 mx-auto mb-10 p-6 border w-full max-w-3xl shadow-lg rounded-md bg-white">
                <div class="flex justify-between items-start gap-4 mb-4">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-gray-500">
                            {{ revisando.revista?.titulo || 'Tema libre' }} · {{ etiqueta(revisando).texto }}
                        </p>
                        <h3 class="text-2xl font-bold text-gray-900 font-serif">{{ revisando.titulo }}</h3>
                        <p class="text-sm text-gray-600">Por {{ revisando.columnista?.nombre || 'Anónimo' }}</p>
                    </div>
                    <button @click="cerrarRevision" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <div class="prose max-w-none font-serif border-y py-4 max-h-[55vh] overflow-y-auto" v-html="revisando.contenido"></div>

                <div v-if="revisando.estado !== 'borrador'" class="mt-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Nota para el columnista
                        <span class="font-normal text-gray-500">(obligatoria si la devuelves; opcional al aprobar)</span>
                    </label>
                    <textarea
                        v-model="nota"
                        rows="3"
                        class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Qué debe revisar, o unas palabras al aprobar."
                    ></textarea>
                    <p v-if="errorRevision" class="mt-1 text-sm text-red-600">{{ errorRevision }}</p>
                    <p v-if="revisando.revista && !revisando.revista.publicada" class="mt-2 text-xs text-gray-500">
                        Al aprobarla queda lista y se publica cuando marques «{{ revisando.revista.titulo }}» como publicada.
                    </p>
                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-3">
                    <button @click="cerrarRevision" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                        Cerrar
                    </button>
                    <button
                        v-if="['enviada', 'aprobada'].includes(revisando.estado)"
                        @click="devolver"
                        :disabled="enviandoRevision"
                        class="px-4 py-2 rounded-md bg-amber-500 hover:bg-amber-600 text-white font-semibold disabled:opacity-50"
                    >
                        Devolver con comentarios
                    </button>
                    <button
                        v-if="['enviada', 'devuelta'].includes(revisando.estado)"
                        @click="aprobar"
                        :disabled="enviandoRevision"
                        class="px-4 py-2 rounded-md bg-green-600 hover:bg-green-700 text-white font-semibold disabled:opacity-50"
                    >
                        Aprobar
                    </button>
                </div>
            </div>
        </div>

        <!-- Formulario modal -->
        <ArticulosForm
            :show="showForm"
            :articulo="selectedArticulo"
            @close="closeForm"
            @success="handleSuccess"
        />
    </div>
</template>

<script>
import axios from 'axios';
import ArticulosForm from './ArticulosForm.vue';

export default {
    name: 'ArticulosManager',

    components: {
        ArticulosForm
    },

    data() {
        return {
            articulos: [],
            loading: false,
            showForm: false,
            selectedArticulo: null,
            successMessage: '',
            searchQuery: '',
            searchTimeout: null,
            // '' = todo menos borradores (los borradores son del columnista hasta que los envía)
            estado: '',
            porRevisar: 0,
            filtrosEstado: [
                { valor: '', texto: 'Todas' },
                { valor: 'enviada', texto: 'Por revisar' },
                { valor: 'aprobada', texto: 'Aprobadas' },
                { valor: 'devuelta', texto: 'Devueltas' },
                { valor: 'borrador', texto: 'Borradores' }
            ],
            revisando: null,
            nota: '',
            errorRevision: '',
            enviandoRevision: false,
            pagination: {
                current_page: 1,
                last_page: 1,
                from: 0,
                to: 0,
                total: 0
            }
        };
    },

    computed: {
        paginationPages() {
            const pages = [];
            const maxPages = 5;
            let startPage = Math.max(1, this.pagination.current_page - Math.floor(maxPages / 2));
            let endPage = Math.min(this.pagination.last_page, startPage + maxPages - 1);

            if (endPage - startPage < maxPages - 1) {
                startPage = Math.max(1, endPage - maxPages + 1);
            }

            for (let i = startPage; i <= endPage; i++) {
                pages.push(i);
            }
            return pages;
        }
    },

    mounted() {
        if (this.$route?.query?.estado) {
            this.estado = this.$route.query.estado;
        }
        this.fetchArticulos();
        this.checkEditParam();
    },

    methods: {
        async fetchArticulos(page = 1) {
            this.loading = true;
            try {
                const response = await axios.get('/api/articulos', {
                    params: {
                        page: page,
                        per_page: 15,
                        search: this.searchQuery,
                        estado: this.estado || undefined
                    }
                });

                this.articulos = response.data.data;
                this.porRevisar = response.data.por_revisar ?? 0;
                this.pagination = {
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    from: response.data.from,
                    to: response.data.to,
                    total: response.data.total
                };
            } catch (error) {
                console.error('Error al cargar artículos:', error);
                this.showSuccessMessage('Error al cargar los artículos');
            } finally {
                this.loading = false;
            }
        },

        etiqueta(articulo) {
            const publicada = !articulo.revista_id || articulo.revista?.publicada;
            switch (articulo.estado) {
                case 'borrador':
                    return { texto: 'Borrador', clase: 'bg-gray-100 text-gray-700 border-gray-300' };
                case 'enviada':
                    return { texto: 'Por revisar', clase: 'bg-amber-100 text-amber-800 border-amber-300' };
                case 'devuelta':
                    return { texto: 'Devuelta', clase: 'bg-red-50 text-red-700 border-red-300' };
                case 'aprobada':
                    return publicada
                        ? { texto: 'Publicada', clase: 'bg-green-50 text-green-800 border-green-300' }
                        : { texto: 'Aprobada · espera el número', clase: 'bg-blue-50 text-blue-800 border-blue-300' };
                default:
                    return { texto: articulo.estado, clase: 'bg-gray-100 text-gray-700 border-gray-300' };
            }
        },

        cambiarEstado(valor) {
            this.estado = valor;
            this.fetchArticulos(1);
        },

        abrirRevision(articulo) {
            this.revisando = articulo;
            this.nota = articulo.nota_editor || '';
            this.errorRevision = '';
        },

        cerrarRevision() {
            this.revisando = null;
            this.nota = '';
            this.errorRevision = '';
        },

        async aprobar() {
            await this.decidir('aprobar', 'Columna aprobada. Le avisamos por correo al columnista.');
        },

        async devolver() {
            if (!this.nota.trim()) {
                this.errorRevision = 'Escribe qué debe revisar antes de devolverla.';
                return;
            }
            await this.decidir('devolver', 'Columna devuelta con tus comentarios.');
        },

        async decidir(accion, mensaje) {
            this.enviandoRevision = true;
            this.errorRevision = '';
            try {
                await axios.post(`/api/articulos/${this.revisando.id}/${accion}`, { nota_editor: this.nota || null });
                this.cerrarRevision();
                this.showSuccessMessage(mensaje);
                this.fetchArticulos(this.pagination.current_page);
            } catch (error) {
                this.errorRevision = error.response?.data?.errors?.nota_editor?.[0]
                    || error.response?.data?.message
                    || 'No se pudo guardar la decisión.';
            } finally {
                this.enviandoRevision = false;
            }
        },

        changePage(page) {
            if (page >= 1 && page <= this.pagination.last_page) {
                this.fetchArticulos(page);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        openCreateModal() {
            this.selectedArticulo = null;
            this.showForm = true;
        },

        openEditModal(articulo) {
            this.selectedArticulo = articulo;
            this.showForm = true;
        },

        closeForm() {
            this.showForm = false;
            this.selectedArticulo = null;
        },

        async deleteArticulo(id) {
            if (!confirm('¿Estás seguro de eliminar este artículo?')) {
                return;
            }

            try {
                await axios.delete(`/api/articulos/${id}`);
                this.showSuccessMessage('Artículo eliminado exitosamente');
                this.fetchArticulos(this.pagination.current_page);
            } catch (error) {
                console.error('Error al eliminar artículo:', error);
                this.showSuccessMessage('Error al eliminar el artículo');
            }
        },

        handleSuccess() {
            this.showSuccessMessage('Artículo guardado exitosamente');
            this.fetchArticulos(this.pagination.current_page);
        },

        showSuccessMessage(message) {
            this.successMessage = message;
            setTimeout(() => {
                this.successMessage = '';
            }, 3000);
        },

        async checkEditParam() {
            const urlParams = new URLSearchParams(window.location.search);
            const editId = urlParams.get('edit');

            if (editId) {
                try {
                    const response = await axios.get(`/api/articulos/${editId}`);
                    this.openEditModal(response.data);
                    // Limpiar el parámetro de la URL
                    window.history.replaceState({}, '', '/articulos-vue');
                } catch (error) {
                    console.error('Error al cargar artículo para editar:', error);
                }
            }
        },

        handleSearch() {
            // Cancelar búsqueda anterior si existe
            if (this.searchTimeout) {
                clearTimeout(this.searchTimeout);
            }

            // Esperar 500ms después de que el usuario deje de escribir
            this.searchTimeout = setTimeout(() => {
                this.fetchArticulos(1); // Buscar desde la página 1
            }, 500);
        }
    }
};
</script>

<style scoped>
/* Estilos adicionales si es necesario */
</style>
