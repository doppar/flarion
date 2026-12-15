<?php

namespace Doppar\Flarion;


trait Tokenable
{
    /**
     * The access token the user is using for the current request.
     *
     * @var \Doppar\Flarion\PersonalAccessToken|null
     */
    protected $accessToken;

    /**
     * Whether the user is authenticated by a first-party session.
     *
     * @var bool
     */
    protected bool $sessionAccess = false;

    /**
     * Get the access tokens that belong to the user.
     */
    public function tokens()
    {
        return $this->linkMany(PersonalAccessToken::class, 'tokenable_id', 'id')
            ->where('actor', $this->tokenActor());
    }

    /**
     * Get the Flarion actor this model authenticates as.
     *
     * @return string
     */
    public function tokenActor(): string
    {
        return Actors::forModel(static::class)
            ?? throw new \InvalidArgumentException(
                'No Flarion actor is configured for [' . static::class . ']. Add one to config/flarion.php.'
            );
    }

    /**
     * Create a new personal access token for the user.
     *
     * @param string $name
     * @param ?DateTimeInterface $expiresAt = null
     * @param array $abilities
     * @return \Doppar\Flarion\NewAccessToken
     */
    public function createToken(string $name, $expireAt = null, array $abilities = ['*']): NewAccessToken
    {
        return app(PersonalAccessToken::class)->createToken($this, $name, $abilities, $expireAt, $this->tokenActor());
    }

    /**
     * Replace an owned personal access token and revoke the old token.
     *
     * @param PersonalAccessToken $oldToken
     * @return NewAccessToken
     */
    public function rotateToken(PersonalAccessToken $oldToken): NewAccessToken
    {
        if (
            $oldToken->actor !== $this->tokenActor()
            || (string) $oldToken->tokenable_id !== (string) $this->getAuthIdentifier()
        ) {
            throw new \InvalidArgumentException('The token does not belong to this user.');
        }

        $expiresAt = $oldToken->expires_at;

        $newToken = $this->createToken(
            $oldToken->name,
            $expiresAt,
            $oldToken->getAbilitiesAttribute()
        );

        $oldToken->delete();

        return $newToken;
    }

    /**
     * Get the access token currently associated with the user.
     *
     * @return \Doppar\Flarion\PersonalAccessToken|null
     */
    public function currentAccessToken(): ?PersonalAccessToken
    {
        return $this->accessToken;
    }

    /**
     * Determine if the current API token has a given scope. A first-party session has every scope.
     *
     * @param string $ability
     * @return bool
     */
    public function tokenCan(string $ability): bool
    {
        return $this->accessToken?->can($ability) ?? $this->sessionAccess;
    }

    /**
     * Set the current access token for the user.
     *
     * @param PersonalAccessToken $accessToken
     * @return self
     */
    public function withAccessToken(PersonalAccessToken $accessToken): self
    {
        $this->accessToken = $accessToken;
        $this->sessionAccess = false;

        return $this;
    }

    /**
     * Mark the user as authenticated by a first-party session.
     *
     * @return self
     */
    public function withSessionAccess(): self
    {
        $this->accessToken = null;
        $this->sessionAccess = true;

        return $this;
    }
}
