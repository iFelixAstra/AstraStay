import { Component, OnInit, inject, ChangeDetectorRef } from '@angular/core';
import { CurrencyPipe } from '@angular/common';
import { MatDialog, MatDialogModule } from '@angular/material/dialog';
import { HospedajesService, FiltrosHospedaje } from '../../core/services/hospedajes.service';
import { AuthService } from '../../core/services/auth.service';
import { AlmacenamientoService } from '../../core/services/almacenamiento.service';
import { HospedajesForm } from '../../forms/hospedajes-form/hospedajes-form';

@Component({
    selector: 'app-hospedajes',
    imports: [
        CurrencyPipe,
        MatDialogModule
    ],
    templateUrl: './hospedajes.html',
    styleUrl: './hospedajes.css'
})
export class Hospedajes implements OnInit {

    private readonly dialog = inject(MatDialog);
    private readonly cdr = inject(ChangeDetectorRef);

    constructor(
        private hospedajesService: HospedajesService,
        public authService: AuthService,
        private almacenamientoService: AlmacenamientoService
    ) { }

    hospedajes: any[] = [];

    ultimoHospedajeId: number | null = null;

    paginaActual = 0;
    limite = 10;
    totalHospedajes = 0;
    cargando = false;

    filtros: FiltrosHospedaje = {
        nombre: '',
        tipo: '',
        provincia: '',
        canton: '',
        estado: ''
    };

    get esAdministrador(): boolean {
        return this.authService.usuarioActual()?.rol === 'administrador';
    }

    get esCliente(): boolean {
        return this.authService.usuarioActual()?.rol === 'cliente';
    }

    ngOnInit(): void {
        this.cargarHospedajes();
        this.cargarUltimoHospedaje();
    }

    async cargarUltimoHospedaje(): Promise<void> {
        this.ultimoHospedajeId =
            await this.almacenamientoService.obtenerHospedaje();

        this.cdr.markForCheck();
    }

    async seleccionarHospedaje(hospedaje: any): Promise<void> {
        try {
            await this.almacenamientoService.guardarHospedaje(
                hospedaje.id_hospedaje
            );

            this.ultimoHospedajeId = hospedaje.id_hospedaje;

            this.cdr.markForCheck();

            alert(`Se guardó "${hospedaje.nombre}" como tu último hospedaje seleccionado.`);
        } catch (error) {
            console.error('Error al guardar hospedaje:', error);
            alert('No se pudo guardar la selección.');
        }
    }

    cargarHospedajes(): void {
        const offset = this.paginaActual * this.limite;

        this.cargando = true;
        this.cdr.markForCheck();

        this.hospedajesService
            .obtenerHospedajes(offset, this.limite, this.filtros)
            .subscribe({
                next: (respuesta) => {
                    this.hospedajes = respuesta.data ?? [];
                    this.totalHospedajes = respuesta.pagination?.total ?? 0;
                    this.cargando = false;

                    this.cdr.markForCheck();
                },
                error: (error) => {
                    console.error('Error al consultar hospedajes:', error);

                    this.hospedajes = [];
                    this.totalHospedajes = 0;
                    this.cargando = false;

                    this.cdr.markForCheck();

                    alert('No se pudieron cargar los hospedajes.');
                }
            });
    }

    actualizarFiltro(
        campo: keyof FiltrosHospedaje,
        event: Event
    ): void {
        const valor = (event.target as HTMLInputElement).value;
        this.filtros[campo] = valor;
    }

    aplicarFiltros(): void {
        this.paginaActual = 0;
        this.cargarHospedajes();
    }

    limpiarFiltros(): void {
        this.filtros = {
            nombre: '',
            tipo: '',
            provincia: '',
            canton: '',
            estado: ''
        };

        this.paginaActual = 0;
        this.cargarHospedajes();
    }

    cambiarPagina(direccion: number): void {
        const nuevaPagina = this.paginaActual + direccion;
        const totalPaginas = Math.ceil(
            this.totalHospedajes / this.limite
        );

        if (nuevaPagina < 0 || nuevaPagina >= totalPaginas) {
            return;
        }

        this.paginaActual = nuevaPagina;
        this.cargarHospedajes();
    }

    get puedeRetroceder(): boolean {
        return this.paginaActual > 0;
    }

    get puedeAvanzar(): boolean {
        return (this.paginaActual + 1) * this.limite < this.totalHospedajes;
    }

    nuevoHospedaje(): void {
        const dialogRef = this.dialog.open(HospedajesForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Registrar hospedaje'
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.hospedajesService.crearHospedaje(resultado).subscribe({
                next: () => {
                    alert('Hospedaje registrado correctamente.');
                    this.cargarHospedajes();
                },
                error: (error) => {
                    console.error('Error al registrar hospedaje:', error);
                    alert('No se pudo registrar el hospedaje.');
                }
            });
        });
    }

    editarHospedaje(hospedaje: any): void {
        const dialogRef = this.dialog.open(HospedajesForm, {
            width: '750px',
            maxWidth: '95vw',
            maxHeight: '90vh',
            data: {
                title: 'Editar hospedaje',
                data: hospedaje
            }
        });

        dialogRef.afterClosed().subscribe(resultado => {
            if (!resultado) return;

            this.hospedajesService
                .actualizarHospedaje(hospedaje.id_hospedaje, resultado)
                .subscribe({
                    next: () => {
                        alert('Hospedaje actualizado correctamente.');
                        this.cargarHospedajes();
                    },
                    error: (error) => {
                        console.error('Error al actualizar hospedaje:', error);
                        alert('No se pudo actualizar el hospedaje.');
                    }
                });
        });
    }

    eliminarHospedaje(hospedaje: any): void {
        const confirmar = confirm(
            `¿Deseas eliminar el hospedaje "${hospedaje.nombre}"?`
        );

        if (!confirmar) return;

        this.hospedajesService
            .eliminarHospedaje(hospedaje.id_hospedaje)
            .subscribe({
                next: () => {
                    alert('Hospedaje eliminado correctamente.');
                    this.cargarHospedajes();
                },
                error: (error) => {
                    console.error('Error al eliminar hospedaje:', error);
                    alert('No se pudo eliminar el hospedaje.');
                }
            });
    }
}
