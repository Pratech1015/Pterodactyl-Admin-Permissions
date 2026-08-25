<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Http\Controllers\Controller;

class AddonController extends Controller
{
    protected string $repoPath;

    public function __construct()
    {
        $this->repoPath = config('admin-logs.repo_path', env('PAP_REPO_PATH', ''));
    }

    public function index(): View
    {
        $status = $this->getUpdateStatus();

        return view('admin.addon.index', $status);
    }

    public function update(Request $request): RedirectResponse
    {
        $lock = '/tmp/pap-update.lock';
        if (file_exists($lock)) {
            $lockAge = time() - filemtime($lock);
            if ($lockAge < 300) {
                return redirect()->route('admin.addon.index')
                    ->with('error', 'An update is already in progress. Please wait.');
            }
        }

        file_put_contents($lock, (string) getmypid());

        try {
            $output = [];
            $exitCode = 0;

            $this->run("git pull --quiet origin 2>&1", $output, $exitCode);
            if ($exitCode !== 0) {
                return redirect()->route('admin.addon.index')
                    ->with('error', 'Git pull failed: ' . implode("\n", $output));
            }

            $this->run('php artisan migrate --force 2>&1', $output, $exitCode);
            $this->run('php artisan config:clear 2>&1', $output, $exitCode);
            $this->run('php artisan config:cache 2>&1', $output, $exitCode);
            $this->run('php artisan route:clear 2>&1', $output, $exitCode);
            $this->run('php artisan route:cache 2>&1', $output, $exitCode);
            $this->run('php artisan view:clear 2>&1', $output, $exitCode);
            $this->run('php artisan view:cache 2>&1', $output, $exitCode);

            @unlink($lock);

            return redirect()->route('admin.addon.index')
                ->with('success', 'Addon updated successfully! New version: ' . $this->getCurrentHash());
        } catch (\Throwable $e) {
            @unlink($lock);

            return redirect()->route('admin.addon.index')
                ->with('error', 'Update failed: ' . $e->getMessage());
        }
    }

    protected function getUpdateStatus(): array
    {
        $currentHash = $this->getCurrentHash();
        $currentShort = substr($currentHash, 0, 7);
        $currentDate = $this->getCommitDate($currentHash);

        $remoteHash = null;
        $remoteShort = null;
        $remoteDate = null;
        $commitsAhead = 0;
        $changelog = [];
        $updateAvailable = false;
        $repoValid = false;

        if (empty($this->repoPath) || !is_dir($this->repoPath . '/.git')) {
            return compact(
                'currentHash', 'currentShort', 'currentDate',
                'remoteHash', 'remoteShort', 'remoteDate',
                'commitsAhead', 'changelog', 'updateAvailable', 'repoValid'
            );
        }

        $repoValid = true;

        exec('cd ' . escapeshellarg($this->repoPath) . ' && git fetch --quiet origin 2>&1');

        $remoteHash = trim(exec('cd ' . escapeshellarg($this->repoPath) . ' && git rev-parse @{u} 2>/dev/null || git rev-parse origin/main 2>/dev/null || git rev-parse origin/master 2>/dev/null') ?: '');
        $remoteShort = $remoteHash ? substr($remoteHash, 0, 7) : null;
        $remoteDate = $remoteHash ? $this->getCommitDate($remoteHash) : null;

        if ($remoteHash && $currentHash !== $remoteHash) {
            $updateAvailable = true;
            $commitsAhead = (int) trim(exec('cd ' . escapeshellarg($this->repoPath) . " && git rev-list {$currentHash}..{$remoteHash} --count 2>/dev/null") ?: '0');

            $logRaw = exec('cd ' . escapeshellarg($this->repoPath) . " && git log --oneline {$currentHash}..{$remoteHash} 2>/dev/null") ?: '';
            $changelog = array_filter(array_map('trim', explode("\n", $logRaw)));
        }

        return compact(
            'currentHash', 'currentShort', 'currentDate',
            'remoteHash', 'remoteShort', 'remoteDate',
            'commitsAhead', 'changelog', 'updateAvailable', 'repoValid'
        );
    }

    protected function getCurrentHash(): string
    {
        if (empty($this->repoPath) || !is_dir($this->repoPath . '/.git')) {
            return 'unknown';
        }

        return trim(exec('cd ' . escapeshellarg($this->repoPath) . ' && git rev-parse HEAD 2>/dev/null') ?: 'unknown');
    }

    protected function getCommitDate(string $hash): ?string
    {
        if (empty($this->repoPath) || !$hash || $hash === 'unknown') {
            return null;
        }

        return trim(exec('cd ' . escapeshellarg($this->repoPath) . " && git log -1 --format='%ci' {$hash} 2>/dev/null") ?: null) ?: null;
    }

    protected function run(string $command, array &$output, int &$exitCode): void
    {
        exec("cd " . escapeshellarg(base_path()) . " && {$command}", $output, $exitCode);
    }
}
