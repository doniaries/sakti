                const initCapacitorPush = async () => {
                    const push = window.Capacitor?.Plugins?.PushNotifications;
                    if (!push) return;
                    try {
                        const perm = await push.requestPermissions();
                        if (perm?.receive !== 'granted') return;

                        if (!window.__saktiCapListenersAttached) {
                            window.__saktiCapListenersAttached = true;

                        await push.addListener('registration', async (token) => {
                            if (!token?.value) return;
                            try {
                                const res = await fetch('/mobile/fcm-token', {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                        'Accept': 'application/json',
                                    },
                                    body: JSON.stringify({ fcm_token: token.value }),
                                });
                                window.Capacitor?.Plugins?.Toast?.show({
                                    text: res.ok ? 'FCM Capacitor terdaftar' : `Gagal simpan FCM (${res.status})`,
                                    duration: 'short',
                                });
                            } catch (err) {
                                window.Capacitor?.Plugins?.Toast?.show({
                                    text: 'Error kirim FCM: ' + (err?.message || err),
                                    duration: 'long',
                                });
                            }
                        });

                        await push.addListener('registrationError', (err) => {
                            window.Capacitor?.Plugins?.Toast?.show({
                                text: 'FCM Reg Error: ' + JSON.stringify(err),
                                duration: 'long',
                            });
                        });

                        await push.addListener('pushNotificationReceived', async (notification) => {
                            const title = notification?.title || 'SAKTI Parpora';
                            const body = notification?.body || '';
                            const text = body ? `${title}: ${body}` : title;
                            window.Capacitor?.Plugins?.Toast?.show({ text, duration: 'long' });
                            if (navigator.vibrate) {
                                navigator.vibrate([250, 150, 250]);
                            }

                            const localNotif = window.Capacitor?.Plugins?.LocalNotifications;
                            if (localNotif) {
                                try {
                                    await localNotif.schedule({
                                        notifications: [{
                                            id: Math.floor(Date.now() % 2147483647),
                                            title,
                                            body,
                                            channelId: 'sakti_high_priority_v2',
                                            sound: 'default',
                                            extra: notification?.data || {},
                                        }],
                                    });
                                } catch (e) {}
                            }
                        });

                        await push.addListener('pushNotificationActionPerformed', (action) => {
                            const targetUrl = action?.notification?.data?.url;
                            if (targetUrl) {
                                window.location.href = targetUrl;
                            }
                        });

                        const localNotifPlugin = window.Capacitor?.Plugins?.LocalNotifications;
                        if (localNotifPlugin?.addListener) {
                            await localNotifPlugin.addListener('localNotificationActionPerformed', (action) => {
                                const targetUrl = action?.notification?.extra?.url;
                                if (targetUrl) {
                                    window.location.href = targetUrl;
                                }
                            });
                        }
                        }

                        if (push.createChannel) {
                            await push.createChannel({
                                id: 'sakti_high_priority',
                                name: 'Notifikasi Penting SAKTI',
                                description: 'Notifikasi real-time presensi, izin, dan agenda',
                                importance: 5,
                                visibility: 1,
                                sound: 'default',
                                vibration: true,
                                lights: true,
                            }).catch(() => {});
                        }

                        await push.register();
                    } catch (e) {}
                };
                if (document.readyState === 'complete') {
                    initCapacitorPush();
                } else {
                    window.addEventListener('load', initCapacitorPush);
                }
                document.addEventListener('livewire:navigated', () => {
                    window.__saktiCapPushInit = false;
                    initCapacitorPush();
                });

                const initCapacitorEnhancements = () => {
                    const plugins = window.Capacitor?.Plugins;
                    if (!plugins || window.__saktiCapEnhancementsInit) return;
                    window.__saktiCapEnhancementsInit = true;

                    if (plugins.App) {
                        let lastBackAt = 0;
                        plugins.App.addListener('backButton', ({ canGoBack }) => {
                            const path = window.location.pathname.replace(/\/+$/, '');
                            const isRoot = path === '/mobile' || path === '/mobile/dashboard';
                            if (!isRoot && (canGoBack || window.history.length > 1)) {
                                window.history.back();
                                return;
                            }
                            const now = Date.now();
                            if (now - lastBackAt < 2000) {
                                plugins.App.exitApp();
                            } else {
                                lastBackAt = now;
                                plugins.Toast?.show({ text: 'Tekan sekali lagi untuk keluar', duration: 'short' });
                            }
                        });
                    }

                    if (plugins.Network) {
                        plugins.Network.addListener('networkStatusChange', (status) => {
                            if (!status.connected) {
                                plugins.Toast?.show({ text: 'Koneksi internet terputus', duration: 'short' });
                            }
                        });
                    }

                    if (plugins.Haptics) {
                        window.addEventListener('notify', (ev) => {
                            const detail = Array.isArray(ev.detail) ? ev.detail[0] : ev.detail;
                            if (detail?.type === 'success') {
                                plugins.Haptics.impact({ style: 'LIGHT' }).catch(() => {});
                            }
                        });
                    }
                };
                window.addEventListener('load', initCapacitorEnhancements);
            })();
