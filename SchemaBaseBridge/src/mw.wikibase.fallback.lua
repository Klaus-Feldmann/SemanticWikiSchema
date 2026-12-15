local wikibase = {}
local php
local source

function wikibase.setupInterface()
    wikibase.setupInterface = nil
    php = mw_interface
    mw_interface = nil
    source = require('mw.swsbase.wikidata')
    mw.wikibase = wikibase
    package.loaded['mw.wikibase'] = wikibase
end

local function backend()
    local extensions = mw.ext or {}
    return extensions.UnlinkedWikibase or extensions.unlinkedwikibase
end

-- An unavailable response may be completed by the UnlinkedWikibase fetch job.
local function read(get, ...)
    local ok, value = pcall(get, ...)
    if ok then
        return value
    end
    php.notePending()
    return nil
end

function wikibase.isValidEntityId(id)
    return source.isValidEntityId(id)
end

function wikibase.getEntityIdForCurrentPage()
    if backend() then
        return read(source.getEntityIdForCurrentPage)
    end
end

function wikibase.getEntityIdForTitle(title, site)
    if backend() and type(title) == 'string' then
        return php.getEntityIdForTitle(title, site)
    end
end

function wikibase.getGlobalSiteId()
    if backend() then
        return php.getGlobalSiteId()
    end
end

local function getRawEntity(id)
    if not backend() then
        return nil
    end
    id = id or wikibase.getEntityIdForCurrentPage()
    if not wikibase.isValidEntityId(id) then
        return nil
    end
    local ok, entity = pcall(source.getEntity, id)
    if not ok then
        -- Returning nil here would let callers select a different item on a cache miss.
        php.notePending()
        error(entity, 2)
    end
    return entity
end

local function term(entity, field, language, withFallback)
    local values = entity[field] or {}
    language = language or mw.language.getContentLanguage().code
    local entry = values[language]
    if entry then
        return entry.value
    end
    if withFallback then
        for _, code in ipairs(mw.language.getFallbacksFor(language)) do
            if values[code] then
                return values[code].value
            end
        end
        return values.mul and values.mul.value or nil
    end
end

local function sitelink(entity, site)
    if site ~= nil and site ~= wikibase.getGlobalSiteId() then
        local link = entity.sitelinks and entity.sitelinks[site]
        return link and link.title or nil
    end
    local api = backend()
    if type(api.getLocalTitle) ~= 'function' then
        return nil
    end
    local title = read(api.getLocalTitle, entity.id)
    local name = title and title.prefixedText
    if name and php.canReadLocalTitle(name) then
        return name
    end
end

local function badges(entity, site)
    site = site or wikibase.getGlobalSiteId()
    local link = entity.sitelinks and entity.sitelinks[site]
    return link and link.badges or {}
end

function wikibase.resolvePropertyId(property)
    if type(property) ~= 'string' or property == '' then
        return nil
    end
    if property:match('^P[1-9]%d*$') then
        return property
    end
    local api = backend()
    if api and type(api.resolvePropertyId) == 'function' then
        return read(api.resolvePropertyId, property)
    end
end

local function statements(entity, property)
    local id = wikibase.resolvePropertyId(property)
    return entity.claims and entity.claims[id] or {}
end

local function bestStatements(entity, property)
    local preferred, normal = {}, {}
    for _, statement in ipairs(statements(entity, property)) do
        if statement.rank == 'preferred' then
            preferred[#preferred + 1] = statement
        elseif statement.rank == 'normal' or statement.rank == nil then
            normal[#normal + 1] = statement
        end
    end
    return #preferred > 0 and preferred or normal
end

local claimRanks = {
    RANK_TRUTH = 3,
    RANK_PREFERRED = 2,
    RANK_NORMAL = 1,
    RANK_DEPRECATED = 0,
}
local rankByName = {
    preferred = claimRanks.RANK_PREFERRED,
    normal = claimRanks.RANK_NORMAL,
    deprecated = claimRanks.RANK_DEPRECATED,
}
wikibase.entity = { claimRanks = claimRanks }

local function formatPropertyValues(entity, property, acceptableRanks)
    local id = wikibase.resolvePropertyId(property)
    if not id then
        return { label = property }
    end

    local accepted = {}
    for _, rank in ipairs(acceptableRanks or { claimRanks.RANK_TRUTH }) do
        accepted[rank] = true
    end
    local best = {}
    if accepted[claimRanks.RANK_TRUTH] then
        for _, statement in ipairs(bestStatements(entity, id)) do
            best[statement] = true
        end
    end

    local values = {}
    for _, statement in ipairs(statements(entity, id)) do
        local snak = statement.mainsnak
        if snak and (best[statement] or accepted[rankByName[statement.rank or 'normal']]) then
            local data = snak.datavalue
            local value
            if snak.snaktype == 'value' and data and data.type == 'string' then
                -- URLs and external identifiers remain text in this API.
                value = data.value
            elseif snak.snaktype == 'somevalue' or snak.snaktype == 'novalue' then
                value = source.renderSnak(snak)
            else
                value = wikibase.renderSnak(snak)
            end
            if type(value) == 'string' and value ~= '' then
                values[#values + 1] = mw.text.nowiki(value)
            end
        end
    end

    local label = property == id and read(wikibase.getLabel, id) or property
    local separator = #values > 1 and mw.message.new('comma-separator'):inContentLanguage():plain() or ''
    return { value = table.concat(values, separator), label = label }
end

local entityMethods = {
    getId = function(self) return self.id end,
    getType = function(self) return self.type end,
    getLabel = function(self, language) return term(self, 'labels', language, true) end,
    getDescription = function(self, language) return term(self, 'descriptions', language, true) end,
    getSitelink = sitelink,
    getBadges = badges,
    getAllStatements = statements,
    getBestStatements = bestStatements,
    formatPropertyValues = formatPropertyValues,
}

function wikibase.getEntity(id)
    local entity = getRawEntity(id)
    return entity and setmetatable(entity, { __index = entityMethods }) or nil
end

function wikibase.entityExists(id)
    return wikibase.isValidEntityId(id) and getRawEntity(id) ~= nil
end

function wikibase.getLabel(id)
    local entity = getRawEntity(id)
    return entity and term(entity, 'labels', nil, true) or nil
end

function wikibase.getLabelByLang(id, language)
    local entity = getRawEntity(id)
    return entity and term(entity, 'labels', language, false) or nil
end

function wikibase.getDescription(id)
    local entity = getRawEntity(id)
    return entity and term(entity, 'descriptions', nil, true) or nil
end

function wikibase.getDescriptionByLang(id, language)
    local entity = getRawEntity(id)
    return entity and term(entity, 'descriptions', language, false) or nil
end

function wikibase.getSitelink(id, site)
    local entity = getRawEntity(id)
    return entity and sitelink(entity, site) or nil
end

function wikibase.getBadges(id, site)
    local entity = getRawEntity(id)
    return entity and badges(entity, site) or {}
end

function wikibase.getAllStatements(id, property)
    local entity = getRawEntity(id)
    return entity and statements(entity, property) or {}
end

function wikibase.getBestStatements(id, property)
    local entity = getRawEntity(id)
    return entity and bestStatements(entity, property) or {}
end

function wikibase.renderSnak(snak)
    local api = backend()
    if api and type(api.renderSnak) == 'function' then
        return read(api.renderSnak, snak) or ''
    end
    return read(source.renderSnak, snak) or ''
end

wikibase.label = wikibase.getLabel
wikibase.description = wikibase.getDescription
wikibase.sitelink = wikibase.getSitelink

return wikibase
