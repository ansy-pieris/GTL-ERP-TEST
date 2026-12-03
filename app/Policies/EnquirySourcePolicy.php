<?php

namespace App\Policies;

// Rules for the Enquiry sources list: the shared Master Data rules with the "sources" keys
class EnquirySourcePolicy extends MasterDataPolicy
{
    protected string $prefix = 'sources';
}