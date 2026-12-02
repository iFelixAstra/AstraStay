import { Injectable } from '@angular/core';
import { Preferences } from '@capacitor/preferences';

@Injectable({
    providedIn: 'root'
})
export class AlmacenamientoService {

    async guardarHospedaje(idHospedaje: number): Promise<void> {
        await Preferences.set({
            key: 'ultimo_hospedaje',
            value: String(idHospedaje)
        });
    }

    async obtenerHospedaje(): Promise<number | null> {
        const { value } = await Preferences.get({
            key: 'ultimo_hospedaje'
        });

        return value ? Number(value) : null;
    }

    async eliminarHospedaje(): Promise<void> {
        await Preferences.remove({
            key: 'ultimo_hospedaje'
        });
    }
}