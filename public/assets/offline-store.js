let connection;
export function database() {
  return (connection ??= new Promise((resolve, reject) => {
    const req = indexedDB.open('bahasakita-v1', 1);
    req.onupgradeneeded = () => {
      const db = req.result;
      db.createObjectStore('attempts', { keyPath: 'id' });
      db.createObjectStore('profile', { keyPath: 'id' });
    };
    req.onsuccess = () => resolve(req.result);
    req.onerror = () => reject(req.error);
  }));
}
async function operate(store, mode, action) {
  const db = await database();
  return new Promise((resolve, reject) => {
    const tx = db.transaction(store, mode),
      request = action(tx.objectStore(store));
    tx.oncomplete = () => resolve(request?.result);
    tx.onerror = () => reject(tx.error);
    tx.onabort = () => reject(tx.error);
  });
}
export const enqueue = (attempt) =>
  operate('attempts', 'readwrite', (s) => s.put(attempt));
export const pending = () => operate('attempts', 'readonly', (s) => s.getAll());
export const remove = (id) =>
  operate('attempts', 'readwrite', (s) => s.delete(id));
export const saveProfile = (profile) =>
  operate('profile', 'readwrite', (s) => s.put({ ...profile, id: 'current' }));
export const getProfile = () =>
  operate('profile', 'readonly', (s) => s.get('current'));
export async function clearDevice() {
  await operate('attempts', 'readwrite', (s) => s.clear());
  await operate('profile', 'readwrite', (s) => s.clear());
}
