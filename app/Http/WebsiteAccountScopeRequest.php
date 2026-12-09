<?php

namespace App\Http;

use Illuminate\Http\Request;

/** Experimental same-origin mount: routing sees the inner path, URLs keep the mount. */
final class WebsiteAccountScopeRequest extends Request
{
    private string $accountScope = '';

    public static function mount(Request $request, string $scope): self
    {
        $mounted = Request::createFrom($request, new self());
        $mounted->accountScope = $scope;
        return $mounted;
    }

    public function getPathInfo(): string
    {
        $path = parent::getPathInfo();
        if ($this->accountScope !== '' && ($path === $this->accountScope || str_starts_with($path, $this->accountScope.'/'))) {
            return substr($path, strlen($this->accountScope)) ?: '/';
        }
        return $path;
    }

    public function root(): string
    {
        return rtrim(parent::root(), '/').$this->accountScope;
    }

    public function getUri(): string
    {
        $uri = parent::getUri();
        if ($this->accountScope === '') return $uri;
        $origin = $this->getSchemeAndHttpHost();
        return $origin.$this->accountScope.substr($uri, strlen($origin));
    }

    public function getUriForPath(string $path): string
    {
        return $this->getSchemeAndHttpHost().$this->accountScope.$path;
    }
}
