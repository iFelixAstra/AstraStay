import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosReservaHospedaje {
    id_usuario?: string | number;
    id_habitacion?: string | number;
    estado?: string;
    fecha_entrada?: string;
    fecha_salida?: string;
}

export interface FiltrosHabitacionesDisponibles {
    id_hospedaje: number;
    cantidad_personas: number;
    fecha_entrada: string;
    fecha_salida: string;
}

@Injectable({
    providedIn: 'root'
})
export class ReservasHospedajeService {

    private apiUrl = `${API_BASE_URL}/reservas-hospedaje`;

    constructor(private http: HttpClient) {}

    obtenerReservas(
        offset: number,
        limit: number,
        filtros: FiltrosReservaHospedaje = {}
    ): Observable<any> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                params = params.set(campo, String(valor));
            }
        });

        return this.http.get<any>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerReserva(id: number): Observable<any> {
        return this.http.get<any>(`${this.apiUrl}/${id}`);
    }

    obtenerHabitacionesDisponibles(
        filtros: FiltrosHabitacionesDisponibles
    ): Observable<any> {

        const params = new HttpParams()
            .set('id_hospedaje', filtros.id_hospedaje)
            .set('cantidad_personas', filtros.cantidad_personas)
            .set('fecha_entrada', filtros.fecha_entrada)
            .set('fecha_salida', filtros.fecha_salida);

        return this.http.get<any>(
            `${this.apiUrl}/disponibles`,
            { params }
        );
    }

    crearReserva(reserva: any): Observable<any> {
        return this.http.post<any>(this.apiUrl, reserva);
    }

    actualizarReserva(id: number, reserva: any): Observable<any> {
        return this.http.put<any>(`${this.apiUrl}/${id}`, reserva);
    }

    cancelarReserva(id: number): Observable<any> {
        return this.http.patch<any>(
            `${this.apiUrl}/${id}/cancelar`,
            {}
        );
    }

    eliminarReserva(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }
}