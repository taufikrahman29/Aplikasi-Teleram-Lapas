import React from 'react';
import { createRoot } from 'react-dom/client';
import { MainApp } from './MainApp';

const rootEl = document.getElementById('root');
if (rootEl) {
    createRoot(rootEl).render(
        <React.StrictMode>
            <MainApp />
        </React.StrictMode>
    );
}