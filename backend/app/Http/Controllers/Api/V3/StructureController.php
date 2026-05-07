<?php

namespace App\Http\Controllers\Api\V3;

use App\Http\Controllers\Controller;
use App\Http\Resources\V3\PostResource;
use App\Http\Resources\V3\SiteResource;
use App\Models\Post;
use App\Models\Site;
use App\Services\CurrentCompanyContextResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;

class StructureController extends Controller
{
    public function __construct(
        private readonly CurrentCompanyContextResolver $companyContextResolver,
    ) {
    }

    public function sites(Request $request): AnonymousResourceCollection
    {
        $context = $this->companyContextResolver->resolveFor(
            $request->user(),
            $request->filled('company_id') ? $request->integer('company_id') : null,
        );

        $sites = Site::query()
            ->with('company')
            ->withinCompanyContext($context)
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->orderBy('name')
            ->paginate(20);

        return SiteResource::collection($sites);
    }

    public function posts(Request $request): AnonymousResourceCollection
    {
        $context = $this->companyContextResolver->resolveFor(
            $request->user(),
            $request->filled('company_id') ? $request->integer('company_id') : null,
        );

        $posts = Post::query()
            ->with(['company', 'site.company', 'zone', 'serviceContract'])
            ->withinCompanyContext($context)
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->when($request->filled('site_id'), fn ($query) => $query->where('site_id', $request->integer('site_id')))
            ->orderBy('name')
            ->paginate(20);

        return PostResource::collection($posts);
    }

    public function showPost(Request $request, Post $post): PostResource
    {
        $context = $this->companyContextResolver->resolveFor(
            $request->user(),
            $request->filled('company_id') ? $request->integer('company_id') : null,
        );

        if (! $context->isGlobal() && ! $context->canAccessCompanyId($post->company_id)) {
            throw new AuthorizationException('El usuario no tiene acceso al puesto solicitado.');
        }

        return new PostResource($post->load(['company', 'site.company', 'zone', 'serviceContract']));
    }
}
