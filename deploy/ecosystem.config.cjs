module.exports = {
  apps: [
    {
      name: 'jobsmitra-frontend',
      cwd: '/srv/jobsmitra/current/frontend',
      script: './node_modules/next/dist/bin/next',
      args: 'start --hostname 127.0.0.1 --port 3000',
      instances: 1,
      autorestart: true,
      max_memory_restart: '700M',
      env: {
        NODE_ENV: 'production',
        BACKEND_ORIGIN: 'http://127.0.0.1:8081',
      },
    },
  ],
};
