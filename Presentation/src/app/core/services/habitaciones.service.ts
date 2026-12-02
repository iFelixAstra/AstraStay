import { Injectable } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { API_BASE_URL } from '../config/api-url';

export interface FiltrosHabitacion {
    numero?: string;
    tipo?: string;
    estado?: string;
    id_hospedaje?: string | number;
}

export interface Habitacion {
    id_habitacion: number;
    id_hospedaje: number;
    numero: string;
    tipo: string;
    descripcion: string | null;
    capacidad: number;
    precio_noche: number;
    estado: 'disponible' | 'mantenimiento';
    hospedaje?: string;
}

export interface RespuestaHabitaciones {
    data: Habitacion[];
    pagination: {
        offset: number;
        limit: number;
        total: number;
    };
}

@Injectable({
    providedIn: 'root'
})
export class HabitacionesService {

    private readonly apiUrl = `${API_BASE_URL}/habitaciones`;

    constructor(private http: HttpClient) {}

    obtenerHabitaciones(
        offset: number,
        limit: number,
        filtros: FiltrosHabitacion = {}
    ): Observable<RespuestaHabitaciones> {

        let params = new HttpParams();

        Object.entries(filtros).forEach(([campo, valor]) => {
            if (
                valor !== undefined &&
                valor !== null &&
                String(valor).trim() !== ''
            ) {
                params = params.set(campo, String(valor).trim());
            }
        });

        return this.http.get<RespuestaHabitaciones>(
            `${this.apiUrl}/filter/${offset}/${limit}`,
            { params }
        );
    }

    obtenerHabitacion(id: number): Observable<{ data: Habitacion }> {
        return this.http.get<{ data: Habitacion }>(
            `${this.apiUrl}/${id}`
        );
    }

    crearHabitacion(habitacion: Partial<Habitacion>): Observable<any> {
        return this.http.post<any>(this.apiUrl, habitacion);
    }

    actualizarHabitacion(
        id: number,
        habitacion: Partial<Habitacion>
    ): Observable<any> {
        return this.http.put<any>(
            `${this.apiUrl}/${id}`,
            habitacion
        );
    }

    eliminarHabitacion(id: number): Observable<any> {
        return this.http.delete<any>(`${this.apiUrl}/${id}`);
    }
}